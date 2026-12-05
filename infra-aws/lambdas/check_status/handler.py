"""GET /v1/charges/{charge_id}: estado del cobro para el polling de WordPress."""
from __future__ import annotations

import time
from typing import Any, Dict

import boto3

from shared.common import HttpError, env, response, verify_wp_signature

_dynamo = None


def _table():
    global _dynamo
    if _dynamo is None:
        _dynamo = boto3.resource("dynamodb").Table(env("TABLE_NAME"))
    return _dynamo


def handler(event: Dict[str, Any], _context: Any = None) -> Dict[str, Any]:
    try:
        verify_wp_signature(event, env("WP_SHARED_SECRET"))
        charge_id = (event.get("pathParameters") or {}).get("charge_id", "")
        if not charge_id:
            raise HttpError(400, "charge_id requerido")
        item = _table().get_item(Key={"charge_id": charge_id}).get("Item")
        if not item:
            raise HttpError(404, "Cobro no encontrado")
        status = item["status"]
        if status == "PENDING" and int(item.get("expires_at", 0)) < int(time.time()):
            status = "EXPIRED"
        return response(200, {
            "charge_id": charge_id, "status": status,
            "amount_mxn": str(item["amount_mxn"]), "paid_at": item.get("paid_at"),
        })
    except HttpError as exc:
        return response(exc.status, {"error": exc.message})
