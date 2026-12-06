#!/usr/bin/env bash
# Elimina archivos *Zone.Identifier del disco y del índice git (AGENTS.md §6).
cd "$(dirname "$0")/.." || exit 1
export GIT_PAGER=cat
find . -not -path './.git/*' -name '*:Zone.Identifier' -print -delete
git ls-files | grep -iE ':Zone\.Identifier$' | while IFS= read -r f; do git rm --cached --ignore-unmatch -- "$f"; done
git status --short
