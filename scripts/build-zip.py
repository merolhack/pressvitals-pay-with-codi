#!/usr/bin/env python3
"""Empaqueta dist/pressvitals-pay-with-codi-<version>.zip respetando .distignore."""
from __future__ import annotations

import fnmatch
import re
import shutil
import tempfile
import zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
SRC = ROOT / "plugin-wordpress" / "pressvitals-pay-with-codi"
DISTIGNORE = ROOT / ".distignore"
DIST_DIR = ROOT / "dist"


def get_version() -> str:
    main_php = (SRC / "pressvitals-pay-with-codi.php").read_text(encoding="utf-8")
    m = re.search(r"^\s*\*\s*Version:\s*([^\s]+)", main_php, re.MULTILINE)
    return m.group(1) if m else "1.0.0"


def load_ignores() -> list[str]:
    if not DISTIGNORE.exists():
        return []
    patterns = []
    for raw in DISTIGNORE.read_text(encoding="utf-8").splitlines():
        line = raw.strip()
        if line and not line.startswith("#"):
            patterns.append(line.lstrip("/"))
    return patterns


def is_ignored(rel: Path, patterns: list[str]) -> bool:
    rel_posix = rel.as_posix()
    for pat in patterns:
        if any(fnmatch.fnmatch(part, pat) for part in rel.parts) or fnmatch.fnmatch(rel_posix, pat):
            return True
    return False


def main() -> None:
    version = get_version()
    patterns = load_ignores()
    DIST_DIR.mkdir(parents=True, exist_ok=True)
    out_base = DIST_DIR / f"pressvitals-pay-with-codi-{version}"
    out_zip = Path(f"{out_base}.zip")
    if out_zip.exists():
        out_zip.unlink()

    with tempfile.TemporaryDirectory() as tmp:
        stage = Path(tmp) / "pressvitals-pay-with-codi"
        for src_file in sorted(SRC.rglob("*")):
            if src_file.is_dir():
                continue
            rel = src_file.relative_to(SRC)
            if is_ignored(rel, patterns):
                continue
            dest = stage / rel
            dest.parent.mkdir(parents=True, exist_ok=True)
            shutil.copy2(src_file, dest)
        shutil.make_archive(str(out_base), "zip", root_dir=tmp, base_dir="pressvitals-pay-with-codi")

    with zipfile.ZipFile(out_zip) as zf:
        names = sorted(zf.namelist())
    print(f"Built: {out_zip.relative_to(ROOT)} ({out_zip.stat().st_size} bytes, {len(names)} entries)")
    for name in names:
        print(f"  {name}")


if __name__ == "__main__":
    main()
