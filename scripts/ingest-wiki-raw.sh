#!/usr/bin/env bash
# Fase 0 del PLAN.md: puebla wiki/raw/ (sin jq). Sin credenciales requeridas.
set -u
export GIT_PAGER=cat
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
mkdir -p "$ROOT/wiki/raw" "$ROOT/wiki/apis" "$ROOT/wiki/concepts"
cd "$ROOT/wiki/raw" || exit 1
fetch() { code=$(curl -sSL --max-time 30 -w '%{http_code}' -o "$1" "$2"); echo "$code $1"; }
fetch pey_llms.txt "https://docs.pey.mx/llms.txt"
fetch pey_openapi.json "https://docs.pey.mx/openapi.json"
fetch ref_pey_skill_codi.md "https://raw.githubusercontent.com/danterobles/pey-skill-codi/main/README.md"
fetch ref_pey_http_lambda.py "https://raw.githubusercontent.com/CR-Sergio/tratoseguro-codi/main/backend/trato/adapters/pey_http.py"
fetch ref_ensayo_real.md "https://raw.githubusercontent.com/feraranas/pey-hackathon/main/docs/ensayo-real.md"
fetch ref_standard_webhooks.ts "https://raw.githubusercontent.com/CristobalMe/puente/main/backend/src/routes/webhooks.ts"
ls -la
