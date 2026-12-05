"""POST /v1/webhooks/pey: valida Standard Webhooks, marca PAID (idempotente) y notifica a WordPress."""
from __future__ import annotations

import json
import time
import urllib.error
import urllib.request
from decimal import Decimal
from typing import Any, Dict, Optional

import boto3
from boto3.dynamodb.conditions import Key
from botocore.exceptions import ClientError

from shared.common import HttpError, env, response, sign_wp, verify_standard_webhook

PAID_EVENTS = {"codi.qr.payment_received", "codi.pn.payment_received"}
_dynamo = None


def _table():
    global _dynamo
    if _dynamo is None:
        _dynamo = boto3.resource("dynamodb").Table(env("TABLE_NAME"))
    return _dynamo


def _find(pey_refs: list) -> Optional[Dict[str, Any]]:
    for ref in pey_refs:
        if not ref:
            continue
        res = _table().query(IndexName="PeyRefIndex", KeyConditionExpression=Key("pey_ref").eq(str(ref)))
        if res.get("Items"):
            return res["Items"][0]
    return None


def notify_wordpress(item: Dict[str, Any], paid_at: int) -> bool:
    url = item.get("wp_callback_url")
    if not url:
        return False
    payload = json.dumps({
        "charge_id": item["charge_id"], "status": "PAID", "amount_mxn": str(item["amount_mxn"]),
        "wp_order_id": item.get("wp_order_id"), "wp_site_id": item.get("wp_site_id"), "paid_at": paid_at,
    }).encode()
    ts = str(int(time.time()))
    req = urllib.request.Request(url, data=payload, method="POST")  # noqa: S310
    req.add_header("Content-Type", "application/json")
    req.add_header("X-PressVitals-Timestamp", ts)
    req.add_header("X-PressVitals-Signature", sign_wp(env("WP_SHARED_SECRET"), ts, payload))
    try:
        with urllib.request.urlopen(req, timeout=8) as resp:  # noqa: S310
            return 200 <= resp.status < 300
    except (urllib.error.URLError, TimeoutError):
        return False


def handler(event: Dict[str, Any], _context: Any = None) -> Dict[str, Any]:
    try:
        body = verify_standard_webhook(event, env("PEY_WEBHOOK_SECRET"))
        msg = json.loads(body, parse_float=Decimal)
        etype = msg.get("type") or msg.get("event")
        if etype not in PAID_EVENTS:
            return response(200, {"ignored": etype})
        data = msg.get("data", msg)
        item = _find([data.get("codiQrId"), data.get("transactionId")])
        if not item:
            return response(200, {"ignored": "charge desconocido"})
        paid_at = int(time.time())
        try:
            _table().update_item(
                Key={"charge_id": item["charge_id"]},
                UpdateExpression="SET #s = :paid, paid_at = :t, pey_transaction_id = :tx, notified = :n",
                ConditionExpression="attribute_not_exists(paid_at)",
                ExpressionAttributeNames={"#s": "status"},
                ExpressionAttributeValues={
                    ":paid": "PAID", ":t": paid_at, ":tx": str(data.get("transactionId") or ""), ":n": False,
                },
            )
        except ClientError as exc:
            if exc.response["Error"]["Code"] != "ConditionalCheckFailedException":
                raise
            item = _table().get_item(Key={"charge_id": item["charge_id"]})["Item"]
            if item.get("notified"):
                return response(200, {"duplicate": True})
            paid_at = int(item.get("paid_at", paid_at))
        if notify_wordpress(item, paid_at):
            _table().update_item(
                Key={"charge_id": item["charge_id"]},
                UpdateExpression="SET notified = :n", ExpressionAttributeValues={":n": True},
            )
            return response(200, {"ok": True})
        return response(502, {"error": "No se pudo notificar a WordPress; Pey reintentara"})
    except HttpError as exc:
        return response(exc.status, {"error": exc.message})
    except ValueError:
        return response(400, {"error": "JSON invalido"})
