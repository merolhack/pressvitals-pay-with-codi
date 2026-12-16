#!/usr/bin/env bash
# Usage: scripts/bump-version.sh 1.0.2

set -euo pipefail

if [ -z "${1:-}" ] || ! [[ "$1" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
    echo "Usage: $0 <X.Y.Z>"
    exit 1
fi

NEW_VERSION="$1"
MAIN_FILE="plugin-wordpress/pressvitals-pay-with-codi/pressvitals-pay-with-codi.php"
README_FILE="plugin-wordpress/pressvitals-pay-with-codi/readme.txt"

if [ ! -f "$MAIN_FILE" ] || [ ! -f "$README_FILE" ]; then
    echo "Run this script from the repository root."
    exit 1
fi

echo "Bumping PressVitals Pay with CoDi to $NEW_VERSION..."
sed -i -E "s/Version:[ \t]+[0-9]+\.[0-9]+\.[0-9]+/Version:           $NEW_VERSION/" "$MAIN_FILE"
sed -i -E "s/define\( 'PVCODI_VERSION', '[0-9]+\.[0-9]+\.[0-9]+' \);/define( 'PVCODI_VERSION', '$NEW_VERSION' );/" "$MAIN_FILE"
sed -i -E "s/Stable tag:[ \t]+[0-9]+\.[0-9]+\.[0-9]+/Stable tag: $NEW_VERSION/" "$README_FILE"

echo "Done! Remember to update == Changelog == in $README_FILE and HISTORY.md."
