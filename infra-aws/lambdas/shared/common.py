"""Utilidades compartidas por las Lambdas (solo stdlib + boto3)."""
from __future__ import annotations

import base64
import hashlib
import hmac
import json
import os
import time
import urllib.error
import urllib.request
from decimal import Decimal
from typing import Any, Dict, Optional

TOLERANCE_S = 300


class HttpError(Exception):
    def __init__(self, status: int, message: str) -> None:
        super().__init__(message)
        self.status = status
        self.message = message


def env(name: str, default: Optional[str] = None) -> str:
    value = os.environ.get(name, default)
    if value is None or value == "":
        raise HttpError(500, f"Falta variable de entorno {name}")
    return value


def response(status: int, body: Dict[str, Any]) -> Dict[str, Any]:
    return {
        "statusCode": status,
        "headers": {"Content-Type": "application/json"},
        "body": json.dumps(body, default=_json_default),
    }


def _json_default(o: Any) -> Any:
    if isinstance(o, Decimal):
        return str(o)
    raise TypeError(f"No serializable: {type(o)}")


def raw_body(event: Dict[str, Any]) -> bytes:
    body = event.get("body") or ""
    if event.get("isBase64Encoded"):
        return base64.b64decode(body)
    return body.encode("utf-8")


def header(event: Dict[str, Any], name: str) -> str:
    wanted = name.lower()
    for key, value in (event.get("headers") or {}).items():
        if key.lower() == wanted:
            return str(value)
    return ""


def sign_wp(secret: str, timestamp: str, body: bytes) -> str:
    msg = timestamp.encode() + b"." + body
    return hmac.new(secret.encode(), msg, hashlib.sha256).hexdigest()


def verify_wp_signature(event: Dict[str, Any], secret: str) -> bytes:
    """Valida X-PressVitals-Timestamp/-Signature (HMAC-SHA256 hex de 'ts.body')."""
    body = raw_body(event)
    ts = header(event, "X-PressVitals-Timestamp")
    sig = header(event, "X-PressVitals-Signature")
    if not ts or not sig:
        raise HttpError(401, "Firma ausente")
    try:
        if abs(time.time() - int(ts)) > TOLERANCE_S:
            raise HttpError(401, "Timestamp fuera de tolerancia")
    except ValueError:
        raise HttpError(401, "Timestamp invalido")
    if not hmac.compare_digest(sign_wp(secret, ts, body), sig):
        raise HttpError(401, "Firma invalida")
    return body


def verify_standard_webhook(event: Dict[str, Any], secret: str) -> bytes:
    """Standard Webhooks: HMAC-SHA256 base64 sobre '{id}.{ts}.{raw_body}'."""
    body = raw_body(event)
    wid = header(event, "webhook-id")
    ts = header(event, "webhook-timestamp")
    sig_header = header(event, "webhook-signature")
    if not (wid and ts and sig_header):
        raise HttpError(401, "Cabeceras webhook ausentes")
    try:
        if abs(time.time() - int(ts)) > TOLERANCE_S:
            raise HttpError(401, "Timestamp fuera de tolerancia")
    except ValueError:
        raise HttpError(401, "Timestamp invalido")
    key = base64.b64decode(secret.split("whsec_", 1)[-1])
    signed = f"{wid}.{ts}.".encode() + body
    expected = base64.b64encode(hmac.new(key, signed, hashlib.sha256).digest()).decode()
    for part in sig_header.split(" "):
        _, _, candidate = part.partition(",")
        if candidate and hmac.compare_digest(expected, candidate):
            return body
    raise HttpError(401, "Firma invalida")


def pey_call(method: str, path: str, body: Optional[dict] = None) -> Dict[str, Any]:
    """Llamada a api.pey.mx con stdlib. Montos en PESOS, parseados con Decimal."""
    base = os.environ.get("PEY_API_BASE_URL", "https://api.pey.mx")
    data = None if body is None else json.dumps(body, default=float).encode()
    req = urllib.request.Request(base + path, data=data, method=method)  # noqa: S310
    req.add_header("Authorization", f"Bearer {env('PEY_API_KEY')}")
    req.add_header("Content-Type", "application/json")
    try:
        with urllib.request.urlopen(req, timeout=8) as resp:  # noqa: S310
            return json.loads(resp.read(), parse_float=Decimal)
    except urllib.error.HTTPError as exc:
        detail = exc.read(300).decode("utf-8", "replace")
        print(json.dumps({"pey_error": exc.code, "method": method, "path": path,
                          "request_keys": sorted((body or {}).keys()), "response": detail}))
        raise HttpError(502, f"Pey respondio {exc.code}")
    except urllib.error.URLError:
        raise HttpError(504, "No se pudo contactar a Pey")
