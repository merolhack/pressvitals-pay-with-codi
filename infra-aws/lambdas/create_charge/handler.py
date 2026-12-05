"""POST /v1/charges: crea un cobro CoDi (QR o push) en Pey y lo guarda en DynamoDB."""
from __future__ import annotations

import json
import os
import re
import time
import uuid
from decimal import Decimal, InvalidOperation
from typing import Any, Dict

import boto3

from shared.common import HttpError, env, pey_call, response, verify_wp_signature

EXPIRATION_S = 600
_dynamo = None


def _table():
    global _dynamo
    if _dynamo is None:
        _dynamo = boto3.resource("dynamodb").Table(env("TABLE_NAME"))
    return _dynamo


def _parse(body: bytes) -> Dict[str, Any]:
    try:
        data = json.loads(body, parse_float=Decimal)
    except ValueError:
        raise HttpError(400, "JSON invalido")
    try:
        amount = Decimal(str(data["amount"])).quantize(Decimal("0.01"))
    except (KeyError, InvalidOperation):
        raise HttpError(400, "amount invalido")
    if amount <= 0 or amount > Decimal("1000000"):
        raise HttpError(400, "amount fuera de rango")
    phone = str(data.get("phone") or "")
    if phone and not re.fullmatch(r"[0-9]{10}", phone):
        raise HttpError(400, "phone debe tener 10 digitos")
    return {
        "amount": amount,
        "concept": str(data.get("concept") or "Pago")[:40],
        "phone": phone,
        "wp_site_id": str(data.get("wp_site_id") or "default")[:100],
        "wp_order_id": str(data.get("wp_order_id") or data.get("reference") or "")[:100],
        "wp_callback_url": str(data.get("wp_callback_url") or os.environ.get("WP_CALLBACK_URL", "")),
    }


def _num_ref(wp_order_id: str) -> str:
    digits = re.sub(r"\D", "", wp_order_id)[-7:]
    return digits or "0"


def handler(event: Dict[str, Any], _context: Any = None) -> Dict[str, Any]:
    try:
        req = _parse(verify_wp_signature(event, env("WP_SHARED_SECRET")))
        charge_id = uuid.uuid4().hex
        common = {
            "amount": float(req["amount"]),
            "concept": req["concept"],
            "expiration": EXPIRATION_S,
            "numRef": _num_ref(req["wp_order_id"]),
            "metadata": {"charge_id": charge_id, "wp_order_id": req["wp_order_id"]},
        }
        bank = os.environ.get("PEY_BANK_ACCOUNT_ID", "").strip()
        # bankAccountId debe ser un ULID (26 chars); si no lo es (placeholder), se omite y Pey usa la cuenta de la API key.
        if re.fullmatch(r"[0-9A-HJKMNP-TV-Z]{26}", bank.upper()):
            common["bankAccountId"] = bank
        elif bank:
            print(json.dumps({"warn": "PEY_BANK_ACCOUNT_ID ignorado: no es un ULID"}))
        if req["phone"]:
            pey = pey_call("POST", "/codi/pn", {**common, "phoneNumber": req["phone"]})
            mode, pey_ref, qr = "push", str(pey["transactionId"]), ""
        else:
            pey = pey_call("POST", "/codi/qr", {**common, "generateImage": True})
            mode, pey_ref, qr = "qr", str(pey["id"]), str(pey.get("qrString") or "")
        now = int(time.time())
        item = {
            "charge_id": charge_id,
            "pey_ref": pey_ref,
            "mode": mode,
            "amount_mxn": req["amount"],
            "concept": req["concept"],
            "status": "PENDING",
            "qr_data": qr,
            "wp_site_id": req["wp_site_id"],
            "wp_order_id": req["wp_order_id"] or charge_id,
            "wp_callback_url": req["wp_callback_url"],
            "created_at": now,
            "expires_at": now + EXPIRATION_S,
        }
        _table().put_item(Item=item)
        return response(201, {
            "charge_id": charge_id, "mode": mode, "status": "PENDING",
            "qr_string": qr, "qr_image": pey.get("qrImage"), "expires_at": item["expires_at"],
        })
    except HttpError as exc:
        return response(exc.status, {"error": exc.message})
