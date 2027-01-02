import base64
import hashlib
import hmac
import json
import os
import sys
import time
from unittest import mock

import pytest

sys.path.insert(0, os.path.join(os.path.dirname(__file__), "..", "lambdas"))
os.environ.update({"WP_SHARED_SECRET": "s3cret", "TABLE_NAME": "t", "PEY_API_KEY": "k",
                   "PEY_WEBHOOK_SECRET": "whsec_" + base64.b64encode(b"key").decode(),
                   "AWS_DEFAULT_REGION": "us-east-2"})

from shared import common  # noqa: E402
from check_status import handler as status  # noqa: E402
from create_charge import handler as create  # noqa: E402
from pey_webhook import handler as webhook  # noqa: E402


def wp_event(body: dict, ts=None):
    raw = json.dumps(body).encode()
    ts = str(ts or int(time.time()))
    return {"body": raw.decode(), "headers": {
        "X-PressVitals-Timestamp": ts,
        "X-PressVitals-Signature": common.sign_wp("s3cret", ts, raw)}}


def pey_event(body: dict, bad=False):
    raw = json.dumps(body).encode()
    ts = str(int(time.time()))
    sig = base64.b64encode(hmac.new(b"key", f"msg_1.{ts}.".encode() + raw, hashlib.sha256).digest()).decode()
    return {"body": raw.decode(), "headers": {
        "webhook-id": "msg_1", "webhook-timestamp": ts,
        "webhook-signature": "v1," + ("AAAA" if bad else sig)}}


def test_wp_signature_rejects_bad_and_stale():
    ev = wp_event({"amount": 1})
    ev["headers"]["X-PressVitals-Signature"] = "00"
    with pytest.raises(common.HttpError):
        common.verify_wp_signature(ev, "s3cret")
    with pytest.raises(common.HttpError):
        common.verify_wp_signature(wp_event({"a": 1}, ts=1), "s3cret")


def test_create_charge_qr_uses_pesos_and_stores():
    table = mock.Mock()
    with mock.patch.object(create, "_table", return_value=table), \
            mock.patch.object(create, "pey_call", return_value={"id": "IDC1", "qrString": "QR", "qrImage": "img"}) as pc:
        res = create.handler(wp_event({"amount": "0.01", "concept": "Test", "wp_order_id": "ord-12"}))
    assert res["statusCode"] == 201
    sent = pc.call_args[0][2]
    assert sent["amount"] == 0.01 and pc.call_args[0][1] == "/codi/qr"
    assert table.put_item.call_args[1]["Item"]["pey_ref"] == "IDC1"


def test_create_charge_unsigned_is_401():
    assert create.handler({"body": "{}", "headers": {}})["statusCode"] == 401


def test_webhook_bad_signature_401():
    assert webhook.handler(pey_event({"type": "x"}, bad=True))["statusCode"] == 401


def test_webhook_marks_paid_and_notifies():
    table = mock.Mock()
    item = {"charge_id": "c1", "amount_mxn": "1.00", "wp_callback_url": "https://x"}
    with mock.patch.object(webhook, "_table", return_value=table), \
            mock.patch.object(webhook, "_find", return_value=item), \
            mock.patch.object(webhook, "notify_wordpress", return_value=True) as n:
        res = webhook.handler(pey_event({"type": "codi.qr.payment_received",
                                         "data": {"codiQrId": "IDC1", "transactionId": "T1"}}))
    assert res["statusCode"] == 200 and n.called
    assert "attribute_not_exists(paid_at)" in table.update_item.call_args_list[0][1]["ConditionExpression"]


def test_check_status_unsigned_is_401():
    assert status.handler({"body": "", "headers": {}, "pathParameters": {"charge_id": "c1"}})["statusCode"] == 401


def test_check_status_missing_or_not_found():
    table = mock.Mock()
    table.get_item.return_value = {}
    with mock.patch.object(status, "_table", return_value=table):
        ev_missing = wp_event({})
        ev_missing["body"] = ""
        ev_missing["headers"]["X-PressVitals-Signature"] = common.sign_wp(
            "s3cret", ev_missing["headers"]["X-PressVitals-Timestamp"], b""
        )
        assert status.handler(ev_missing)["statusCode"] == 400
        ev_missing["pathParameters"] = {"charge_id": "nope"}
        assert status.handler(ev_missing)["statusCode"] == 404


def test_check_status_marks_pending_expired():
    table = mock.Mock()
    table.get_item.return_value = {
        "Item": {"charge_id": "c1", "status": "PENDING", "amount_mxn": "0.01", "expires_at": int(time.time()) - 10}
    }
    with mock.patch.object(status, "_table", return_value=table):
        ev = wp_event({})
        ev["body"] = ""
        ev["headers"]["X-PressVitals-Signature"] = common.sign_wp(
            "s3cret", ev["headers"]["X-PressVitals-Timestamp"], b""
        )
        ev["pathParameters"] = {"charge_id": "c1"}
        res = status.handler(ev)
    assert res["statusCode"] == 200
    assert json.loads(res["body"])["status"] == "EXPIRED"


def test_check_status_returns_paid():
    table = mock.Mock()
    table.get_item.return_value = {
        "Item": {
            "charge_id": "c2",
            "status": "PAID",
            "amount_mxn": "1.00",
            "expires_at": int(time.time()) + 300,
            "paid_at": "2026-12-09T12:00:00Z",
        }
    }
    with mock.patch.object(status, "_table", return_value=table):
        ev = wp_event({})
        ev["body"] = ""
        ev["headers"]["X-PressVitals-Signature"] = common.sign_wp(
            "s3cret", ev["headers"]["X-PressVitals-Timestamp"], b""
        )
        ev["pathParameters"] = {"charge_id": "c2"}
        res = status.handler(ev)
    assert res["statusCode"] == 200
    body = json.loads(res["body"])
    assert body["status"] == "PAID" and body["paid_at"] == "2026-12-09T12:00:00Z"
