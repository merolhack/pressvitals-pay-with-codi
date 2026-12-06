#!/usr/bin/env python3
"""Genera los assets PNG requeridos por WordPress.org SVN en .wordpress-org/."""
from pathlib import Path
from PIL import Image, ImageDraw, ImageFont

OUT = Path(__file__).resolve().parent.parent / ".wordpress-org"
OUT.mkdir(parents=True, exist_ok=True)

GREEN = (11, 107, 58)
DARK = (15, 23, 42)
SLATE = (51, 65, 85)
LIGHT = (248, 250, 252)
WHITE = (255, 255, 255)
ACCENT = (16, 185, 129)
BORDER = (203, 213, 225)


def load_font(size: int):
    for path in (
        "/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf",
        "/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf",
    ):
        if Path(path).exists():
            return ImageFont.truetype(path, size)
    return ImageFont.load_default()


def draw_qr_motif(draw: ImageDraw.ImageDraw, x: int, y: int, s: int, fg=WHITE):
    cell = s // 7
    pattern = [
        "1110111",
        "1010101",
        "1110111",
        "0001000",
        "1110101",
        "1010010",
        "1110101",
    ]
    for r, row in enumerate(pattern):
        for c, ch in enumerate(row):
            if ch == "1":
                draw.rectangle([x + c * cell, y + r * cell, x + (c + 1) * cell - 2, y + (r + 1) * cell - 2], fill=fg)


def make_icon(size: int, filename: str):
    img = Image.new("RGB", (size, size), GREEN)
    d = ImageDraw.Draw(img)
    pad = size // 8
    d.rounded_rectangle([pad // 2, pad // 2, size - pad // 2, size - pad // 2], radius=size // 6, fill=DARK)
    qr_size = int(size * 0.52)
    draw_qr_motif(d, (size - qr_size) // 2, int(size * 0.16), qr_size, ACCENT)
    font = load_font(max(12, size // 8))
    d.text((size // 2, int(size * 0.82)), "CoDi®", fill=WHITE, font=font, anchor="mm")
    img.save(OUT / filename, "PNG")


def make_banner(w: int, h: int, filename: str):
    img = Image.new("RGB", (w, h), DARK)
    d = ImageDraw.Draw(img)
    d.rectangle([0, 0, w, max(6, h // 40)], fill=ACCENT)
    qr_s = int(h * 0.62)
    draw_qr_motif(d, int(w * 0.07), (h - qr_s) // 2, qr_s, ACCENT)
    f_title = load_font(max(24, h // 7))
    f_sub = load_font(max(14, h // 13))
    tx = int(w * 0.28)
    d.text((tx, int(h * 0.36)), "PressVitals Pay with CoDi", fill=WHITE, font=f_title, anchor="lm")
    d.text((tx, int(h * 0.62)), "0% Commission CoDi® Payments for WordPress & WooCommerce", fill=(203, 213, 225), font=f_sub, anchor="lm")
    img.save(OUT / filename, "PNG")


def make_screenshot(filename: str, title: str, subtitle: str, lines: list, with_qr: bool = False):
    w, h = 1200, 750
    img = Image.new("RGB", (w, h), LIGHT)
    d = ImageDraw.Draw(img)
    d.rectangle([0, 0, w, 64], fill=DARK)
    f_head = load_font(24)
    f_title = load_font(30)
    f_body = load_font(20)
    d.text((36, 32), "PressVitals Pay with CoDi — WordPress Plugin", fill=WHITE, font=f_head, anchor="lm")
    d.rounded_rectangle([60, 100, w - 60, h - 60], radius=16, fill=WHITE, outline=BORDER, width=2)
    d.text((100, 155), title, fill=DARK, font=f_title, anchor="lm")
    d.text((100, 198), subtitle, fill=SLATE, font=f_body, anchor="lm")
    y = 260
    for line in lines:
        d.rounded_rectangle([100, y, w - (420 if with_qr else 100), y + 54], radius=8, fill=LIGHT, outline=BORDER, width=1)
        d.text((120, y + 27), line, fill=DARK, font=f_body, anchor="lm")
        y += 74
    if with_qr:
        d.rounded_rectangle([w - 380, 250, w - 100, 560], radius=12, fill=LIGHT, outline=GREEN, width=3)
        draw_qr_motif(d, w - 335, 280, 190, DARK)
        d.text((w - 240, 515), "Scan with Bank App", fill=GREEN, font=f_body, anchor="mm")
    img.save(OUT / filename, "PNG")


if __name__ == "__main__":
    make_icon(128, "icon-128x128.png")
    make_icon(256, "icon-256x256.png")
    make_banner(772, 250, "banner-772x250.png")
    make_banner(1544, 500, "banner-1544x500.png")
    make_screenshot(
        "screenshot-1.png",
        "Settings -> PressVitals CoDi",
        "Connect WordPress to your AWS API Gateway with HMAC-SHA256.",
        [
            "API Gateway URL: https://xxxx.execute-api.us-east-2.amazonaws.com/prod",
            "Shared Secret Key: •••••••••••••••••••••••• (or PVC_SHARED_SECRET)",
            "Payment Mode: QR CoDi® / Mobile Push (10 digits)",
            "Connection Test: HTTP 404 signed -> AWS HMAC verified",
        ],
    )
    make_screenshot(
        "screenshot-2.png",
        "Standalone Shortcode: [pressvitals_codi_pay]",
        "Accept CoDi® payments on any page without WooCommerce.",
        [
            "Concept: Pro Plan — $99.00 MXN",
            "Tamper-proof HMAC token (wp_salt)",
            "Live 3-second polling + countdown timer",
            "Fires pressvitals_codi_payment_completed",
        ],
        with_qr=True,
    )
    make_screenshot(
        "screenshot-3.png",
        "WooCommerce Gateway: Pagar con CoDi® (Pey)",
        "Automatic order completion via Standard Webhooks + DynamoDB.",
        [
            "Order #1001 — Total: $99.00 MXN",
            "Status: on-hold -> processing / completed",
            "Private order note with Banxico CoDi® ID",
            "0% Pey commission on CoDi® settlements",
        ],
        with_qr=True,
    )
    for p in sorted(OUT.glob("*.png")):
        with Image.open(p) as im:
            print(f"{p.name}: {im.size}")
