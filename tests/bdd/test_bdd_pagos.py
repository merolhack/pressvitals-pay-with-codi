"""Pruebas BDD y de seguridad para pago CoDi® Sin WooCommerce y Con WooCommerce."""
from __future__ import annotations

import hashlib
import hmac
import json
import os
import re
import subprocess
import time
import urllib.error
import urllib.request
from pathlib import Path

import pytest

ROOT = Path(__file__).resolve().parents[2]
FEATURES_DIR = Path(__file__).resolve().parent / "features"
WP_STANDALONE_URL = "http://localhost:8081"
WP_WOO_URL = "http://localhost:8083"
WP_STANDALONE_CTN = "docker-wp-latest-1"
WP_WOO_CTN = "docker-wp-woo-1"


def _load_env_secret() -> str:
    env_file = ROOT / ".env"
    if env_file.exists():
        for line in env_file.read_text(encoding="utf-8").splitlines():
            line = line.strip()
            if line.startswith("WP_SHARED_SECRET="):
                return line.split("=", 1)[1].strip().strip('"').strip("'")
    if os.environ.get("WP_SHARED_SECRET"):
        return os.environ["WP_SHARED_SECRET"]
    raise RuntimeError("WP_SHARED_SECRET no encontrado en entorno ni .env")


def _http_get(url: str, headers: dict[str, str] | None = None) -> tuple[int, str]:
    req = urllib.request.Request(url, headers=headers or {}, method="GET")
    try:
        with urllib.request.urlopen(req, timeout=10) as resp:
            return resp.status, resp.read().decode("utf-8", errors="replace")
    except urllib.error.HTTPError as exc:
        return exc.code, exc.read().decode("utf-8", errors="replace")


def _http_post_json(
    url: str, payload: dict, headers: dict[str, str] | None = None
) -> tuple[int, str]:
    body = json.dumps(payload, separators=(",", ":")).encode("utf-8")
    hdrs = {"Content-Type": "application/json"}
    if headers:
        hdrs.update(headers)
    req = urllib.request.Request(url, data=body, headers=hdrs, method="POST")
    try:
        with urllib.request.urlopen(req, timeout=10) as resp:
            return resp.status, resp.read().decode("utf-8", errors="replace")
    except urllib.error.HTTPError as exc:
        return exc.code, exc.read().decode("utf-8", errors="replace")


def _sign_wp_webhook(secret: str, body: str) -> tuple[str, str]:
    ts = str(int(time.time()))
    sig = hmac.new(
        secret.encode("utf-8"),
        f"{ts}.{body}".encode("utf-8"),
        hashlib.sha256,
    ).hexdigest()
    return ts, sig


def _wp_cli(container: str, *args: str) -> str:
    cmd = ["docker", "exec", "-u", "www-data", container, "wp", *args]
    res = subprocess.run(cmd, capture_output=True, text=True, check=True, timeout=20)
    return res.stdout.strip()


def _wp_eval_php(container: str, php_body: str) -> str:
    script = f"<?php\n{php_body}\n"
    cmd = ["docker", "exec", "-i", "-u", "www-data", container, "wp", "eval-file", "-"]
    res = subprocess.run(
        cmd, input=script, capture_output=True, text=True, check=True, timeout=20
    )
    return res.stdout.strip()


def test_bdd_feature_files_well_formed() -> None:
    expected = {
        "pago_sin_woocommerce.feature": 3,
        "pago_con_woocommerce.feature": 3,
    }
    for fname, min_scenarios in expected.items():
        text = (FEATURES_DIR / fname).read_text(encoding="utf-8")
        assert "# language: es" in text
        scenarios = re.findall(r"^\s*Escenario:", text, re.MULTILINE)
        assert len(scenarios) == min_scenarios


def test_bdd_sin_woocommerce_render_shortcode() -> None:
    plugins = _wp_cli(WP_STANDALONE_CTN, "plugin", "list", "--status=active", "--field=name")
    assert "pressvitals-pay-with-codi" in plugins.splitlines()
    assert "woocommerce" not in plugins.splitlines()

    code, html = _http_get(f"{WP_STANDALONE_URL}/prueba-codi-shortcode/")
    assert code == 200
    assert 'class="pvcodi-box"' in html
    assert "data-token=" in html
    assert "data-expires=" in html
    assert "Pagar con CoDi®" in html
    assert "Tiempo restante: " in html


def test_bdd_sin_woocommerce_rest_security_checks() -> None:
    _, html = _http_get(f"{WP_STANDALONE_URL}/prueba-codi-shortcode/")
    nonce_m = re.search(r'"nonce":"([a-f0-9]+)"', html)
    token_m = re.search(r'data-token="([a-f0-9]+)"', html)
    expires_m = re.search(r'data-expires="([0-9]+)"', html)
    concept_m = re.search(r'data-concept="([^"]+)"', html)
    ref_m = re.search(r'data-reference="([^"]*)"', html)
    assert nonce_m and token_m and expires_m and concept_m and ref_m

    # 1. Sin nonce -> 401
    no_nonce_status, _ = _http_post_json(
        f"{WP_STANDALONE_URL}/wp-json/pressvitals-codi/v1/create",
        {
            "amount": "0.01",
            "currency": "MXN",
            "concept": concept_m.group(1),
            "reference": ref_m.group(1),
            "expires": int(expires_m.group(1)),
            "token": token_m.group(1),
        },
    )
    assert no_nonce_status == 401

    # 2. Con nonce pero monto alterado -> 403
    tamper_status, _ = _http_post_json(
        f"{WP_STANDALONE_URL}/wp-json/pressvitals-codi/v1/create",
        {
            "amount": "999.00",
            "currency": "MXN",
            "concept": concept_m.group(1),
            "reference": ref_m.group(1),
            "expires": int(expires_m.group(1)),
            "token": token_m.group(1),
        },
        headers={"X-WP-Nonce": nonce_m.group(1)},
    )
    assert tamper_status == 403

    # 3. GET /status/{id} sin nonce -> 401
    st_no_nonce, _ = _http_get(f"{WP_STANDALONE_URL}/wp-json/pressvitals-codi/v1/status/charge_test_1")
    assert st_no_nonce == 401

    # 4. GET /status/{id} con nonce de invitado pero SIN status_token -> 403
    st_no_tok, _ = _http_get(
        f"{WP_STANDALONE_URL}/wp-json/pressvitals-codi/v1/status/charge_test_1",
        headers={"X-WP-Nonce": nonce_m.group(1)},
    )
    assert st_no_tok == 403

    # 5. GET /status/{id} con status_token de otro charge_id -> 403
    other_exp = int(time.time()) + 600
    other_tok = _wp_eval_php(
        WP_STANDALONE_CTN,
        f"echo PVCODI_REST_API::status_token('other_charge', {other_exp});",
    )
    st_wrong_id, _ = _http_get(
        f"{WP_STANDALONE_URL}/wp-json/pressvitals-codi/v1/status/charge_test_1",
        headers={
            "X-WP-Nonce": nonce_m.group(1),
            "X-PressVitals-Token": other_tok,
            "X-PressVitals-Expires": str(other_exp),
        },
    )
    assert st_wrong_id == 403


def test_bdd_sin_woocommerce_webhook_hmac_and_idempotency() -> None:
    secret = _load_env_secret()
    charge_id = f"bdd_standalone_{int(time.time() * 1000)}"
    payload = {"charge_id": charge_id, "status": "PAID", "amount_mxn": "0.01", "currency": "MXN"}
    body_str = json.dumps(payload, separators=(",", ":"))

    bad_status, _ = _http_post_json(
        f"{WP_STANDALONE_URL}/wp-json/pressvitals-codi/v1/webhook",
        payload,
        headers={"X-PressVitals-Timestamp": str(int(time.time())), "X-PressVitals-Signature": "deadbeef"},
    )
    assert bad_status == 401

    try:
        ts, sig = _sign_wp_webhook(secret, body_str)
        ok_status, ok_resp = _http_post_json(
            f"{WP_STANDALONE_URL}/wp-json/pressvitals-codi/v1/webhook",
            payload,
            headers={"X-PressVitals-Timestamp": ts, "X-PressVitals-Signature": sig},
        )
        assert ok_status == 200
        assert json.loads(ok_resp).get("ok") is True

        transient_key = "pvcodi_done_" + hashlib.md5(charge_id.encode("utf-8")).hexdigest()
        val = _wp_cli(WP_STANDALONE_CTN, "transient", "get", transient_key)
        assert val == "1"

        ts2, sig2 = _sign_wp_webhook(secret, body_str)
        ok_status2, _ = _http_post_json(
            f"{WP_STANDALONE_URL}/wp-json/pressvitals-codi/v1/webhook",
            payload,
            headers={"X-PressVitals-Timestamp": ts2, "X-PressVitals-Signature": sig2},
        )
        assert ok_status2 == 200
    finally:
        transient_key = "pvcodi_done_" + hashlib.md5(charge_id.encode("utf-8")).hexdigest()
        _wp_cli(WP_STANDALONE_CTN, "transient", "delete", transient_key)


def test_bdd_con_woocommerce_shop_and_blocks_ready() -> None:
    plugins = _wp_cli(WP_WOO_CTN, "plugin", "list", "--status=active", "--field=name").splitlines()
    assert "woocommerce" in plugins
    assert "pressvitals-pay-with-codi" in plugins

    gw_settings = json.loads(
        _wp_cli(WP_WOO_CTN, "option", "get", "woocommerce_pvcodi_settings", "--format=json")
    )
    assert gw_settings.get("enabled") == "yes"

    code, html = _http_get(f"{WP_WOO_URL}/shop/")
    assert code == 200
    assert "Great things are on the horizon" not in html
    assert "Prueba CoDi WooCommerce" in html

    blocks_ok = _wp_eval_php(
        WP_WOO_CTN,
        "echo class_exists('PVCODI_WC_Gateway_Blocks') ? 'blocks_loaded' : 'missing';",
    )
    assert blocks_ok == "blocks_loaded"


def _create_temp_woo_order(charge_id: str) -> int:
    expires_at = int(time.time()) + 600
    out = _wp_eval_php(
        WP_WOO_CTN,
        f"""
        $order = wc_create_order();
        $order->set_payment_method('pvcodi');
        $order->set_currency('MXN');
        $order->set_total('0.01');
        $order->update_meta_data('_pvcodi_charge_id', '{charge_id}');
        $order->update_meta_data('_pvcodi_mode', 'qr');
        $order->update_meta_data('_pvcodi_expires_at', {expires_at});
        $order->update_meta_data('_pvcodi_amount', '0.01');
        $order->update_meta_data('_pvcodi_currency', 'MXN');
        $order->update_status('pending', 'BDD test');
        $order->save();
        echo $order->get_id();
        """,
    )
    return int(out)


def _delete_temp_woo_order(order_id: int, charge_id: str) -> None:
    transient_key = "pvcodi_done_" + hashlib.md5(charge_id.encode("utf-8")).hexdigest()
    subprocess.run(
        ["docker", "exec", "-u", "www-data", WP_WOO_CTN, "wp", "transient", "delete", transient_key],
        capture_output=True,
        text=True,
        timeout=10,
    )
    _wp_eval_php(
        WP_WOO_CTN,
        f"""
        $order = wc_get_order({order_id});
        if ($order) {{ $order->delete(true); }}
        """,
    )


def _order_state(order_id: int) -> dict:
    return json.loads(
        _wp_eval_php(
            WP_WOO_CTN,
            f"""
            $o = wc_get_order({order_id});
            $notes = wc_get_order_notes(array('order_id' => {order_id}));
            $codi_notes = array_values(array_filter($notes, function($n) {{
                return strpos($n->content, 'CoDi® confirmado.') !== false;
            }}));
            echo json_encode(array(
                'status' => $o->get_status(),
                'is_paid' => $o->is_paid(),
                'tx_id' => $o->get_transaction_id(),
                'note_count' => count($codi_notes),
                'note' => $codi_notes ? $codi_notes[0]->content : '',
            ));
            """,
        )
    )


def test_bdd_con_woocommerce_receipt_page_and_webhook_completion() -> None:
    secret = _load_env_secret()
    charge_id = f"bdd_woo_{int(time.time() * 1000)}"
    order_id = _create_temp_woo_order(charge_id)
    try:
        pay_url = _wp_eval_php(
            WP_WOO_CTN,
            f"echo wc_get_order({order_id})->get_checkout_payment_url(true);",
        ).replace("http://localhost/", f"{WP_WOO_URL}/")
        assert "/checkout/order-pay/" in pay_url
        pay_code, pay_html = _http_get(pay_url)
        assert pay_code == 200
        assert "cannot be paid for" not in pay_html
        assert f'data-charge-id="{charge_id}"' in pay_html
        assert "data-status-token=" in pay_html
        assert "data-expires-at=" in pay_html
        assert "Tiempo restante: " in pay_html

        # Autorización /status/{id} con token válido ligado a la orden no devuelve 403
        nonce_m = re.search(r'"nonce":"([a-f0-9]+)"', pay_html)
        stok_m = re.search(r'data-status-token="([a-f0-9]+)"', pay_html)
        exp_m = re.search(r'data-expires-at="([0-9]+)"', pay_html)
        assert nonce_m and stok_m and exp_m
        st_code, _ = _http_get(
            f"{WP_WOO_URL}/wp-json/pressvitals-codi/v1/status/{charge_id}",
            headers={
                "X-WP-Nonce": nonce_m.group(1),
                "X-PressVitals-Token": stok_m.group(1),
                "X-PressVitals-Expires": exp_m.group(1),
            },
        )
        assert st_code not in (401, 403)

        # /create ligado a orden: sin order_key ni sesión -> 403
        create_exp = int(time.time()) + 600
        create_tok = _wp_eval_php(
            WP_WOO_CTN,
            f"echo PVCODI_REST_API::create_token('0.01', 'MXN', 'Pedido {order_id}', '{order_id}', {create_exp}, {order_id});",
        )
        unauth_create, _ = _http_post_json(
            f"{WP_WOO_URL}/wp-json/pressvitals-codi/v1/create",
            {
                "amount": "0.01",
                "currency": "MXN",
                "concept": f"Pedido {order_id}",
                "reference": str(order_id),
                "order_id": order_id,
                "expires": create_exp,
                "token": create_tok,
            },
            headers={"X-WP-Nonce": nonce_m.group(1)},
        )
        assert unauth_create == 403

        payload = {
            "charge_id": charge_id,
            "status": "PAID",
            "amount_mxn": "0.01",
            "currency": "MXN",
            "wp_order_id": str(order_id),
        }
        body_str = json.dumps(payload, separators=(",", ":"))
        for _ in range(2):
            ts, sig = _sign_wp_webhook(secret, body_str)
            st, resp = _http_post_json(
                f"{WP_WOO_URL}/wp-json/pressvitals-codi/v1/webhook",
                payload,
                headers={"X-PressVitals-Timestamp": ts, "X-PressVitals-Signature": sig},
            )
            assert st == 200
            assert json.loads(resp).get("ok") is True

        # Replay tardío con EXPIRED no debe revertir una orden ya pagada
        exp_payload = {"charge_id": charge_id, "status": "EXPIRED", "wp_order_id": str(order_id)}
        exp_str = json.dumps(exp_payload, separators=(",", ":"))
        ts_e, sig_e = _sign_wp_webhook(secret, exp_str)
        st_e, _ = _http_post_json(
            f"{WP_WOO_URL}/wp-json/pressvitals-codi/v1/webhook",
            exp_payload,
            headers={"X-PressVitals-Timestamp": ts_e, "X-PressVitals-Signature": sig_e},
        )
        assert st_e == 200

        state = _order_state(order_id)
        assert state["is_paid"] is True
        assert state["tx_id"] == charge_id
        assert state["note_count"] == 1
        assert charge_id in state["note"]
    finally:
        _delete_temp_woo_order(order_id, charge_id)


@pytest.mark.parametrize(
    "wh_status,expected_wc_status",
    [
        ("PENDING", "pending"),
        ("FAILED", "failed"),
        ("EXPIRED", "cancelled"),
        ("CANCELLED", "cancelled"),
        ("UNKNOWN_STATE", "pending"),
    ],
)
def test_bdd_con_woocommerce_non_paid_webhooks_never_complete_order(
    wh_status: str, expected_wc_status: str
) -> None:
    secret = _load_env_secret()
    charge_id = f"bdd_nonpaid_{wh_status.lower()}_{int(time.time() * 1000)}"
    order_id = _create_temp_woo_order(charge_id)
    try:
        payload = {"charge_id": charge_id, "status": wh_status, "amount_mxn": "0.01", "currency": "MXN"}
        body_str = json.dumps(payload, separators=(",", ":"))
        ts, sig = _sign_wp_webhook(secret, body_str)
        st, _ = _http_post_json(
            f"{WP_WOO_URL}/wp-json/pressvitals-codi/v1/webhook",
            payload,
            headers={"X-PressVitals-Timestamp": ts, "X-PressVitals-Signature": sig},
        )
        assert st == 200
        state = _order_state(order_id)
        assert state["is_paid"] is False
        assert state["status"] == expected_wc_status
        assert state["note_count"] == 0
    finally:
        _delete_temp_woo_order(order_id, charge_id)


def test_bdd_con_woocommerce_webhook_mismatch_amount_or_reference_rejected() -> None:
    secret = _load_env_secret()
    charge_id = f"bdd_mismatch_{int(time.time() * 1000)}"
    order_id = _create_temp_woo_order(charge_id)
    try:
        # Monto distinto -> no completa pago
        bad_amount = {
            "charge_id": charge_id,
            "status": "PAID",
            "amount_mxn": "99.99",
            "currency": "MXN",
            "wp_order_id": str(order_id),
        }
        body_a = json.dumps(bad_amount, separators=(",", ":"))
        ts_a, sig_a = _sign_wp_webhook(secret, body_a)
        st_a, _ = _http_post_json(
            f"{WP_WOO_URL}/wp-json/pressvitals-codi/v1/webhook",
            bad_amount,
            headers={"X-PressVitals-Timestamp": ts_a, "X-PressVitals-Signature": sig_a},
        )
        assert st_a == 200
        assert _order_state(order_id)["is_paid"] is False

        # Referencia distinta (con nuevo charge_id para no chocar con pvcodi_done_)
        charge_id2 = f"bdd_mismatch_ref_{int(time.time() * 1000)}"
        order_id2 = _create_temp_woo_order(charge_id2)
        try:
            bad_ref = {
                "charge_id": charge_id2,
                "status": "PAID",
                "amount_mxn": "0.01",
                "currency": "MXN",
                "wp_order_id": "999999",
            }
            body_r = json.dumps(bad_ref, separators=(",", ":"))
            ts_r, sig_r = _sign_wp_webhook(secret, body_r)
            st_r, _ = _http_post_json(
                f"{WP_WOO_URL}/wp-json/pressvitals-codi/v1/webhook",
                bad_ref,
                headers={"X-PressVitals-Timestamp": ts_r, "X-PressVitals-Signature": sig_r},
            )
            assert st_r == 200
            assert _order_state(order_id2)["is_paid"] is False
        finally:
            _delete_temp_woo_order(order_id2, charge_id2)
    finally:
        _delete_temp_woo_order(order_id, charge_id)


def test_bdd_docker_debug_logs_clean() -> None:
    for container in (WP_STANDALONE_CTN, WP_WOO_CTN):
        res = subprocess.run(
            [
                "docker",
                "exec",
                "-u",
                "www-data",
                container,
                "bash",
                "-c",
                "grep -vE 'Automatic (plugin |theme )?updates' wp-content/debug.log 2>/dev/null | grep -q . && cat wp-content/debug.log || echo CLEAN",
            ],
            capture_output=True,
            text=True,
            check=True,
            timeout=10,
        )
        assert res.stdout.strip() == "CLEAN", f"{container} debug.log:\n{res.stdout}"
