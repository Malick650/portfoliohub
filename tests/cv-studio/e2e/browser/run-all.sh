#!/bin/bash
# Lance le banc d'essai (server.cjs, port 8791) puis TOUS les scénarios navigateur, l'un après l'autre.
# Prérequis : puppeteer-core + @sparticuz/chromium installés quelque part ; NODE_PATH doit pointer sur ce « node_modules »
#   (par défaut /tmp/pt/node_modules). Aucune base de données, aucun réseau : l'IA et les API sont simulées par server.cjs.
# Usage : bash tests/cv-studio/e2e/browser/run-all.sh          (SHOT_DIR=/chemin pour choisir où écrire les captures)
# Code de sortie : 0 si tout passe, 1 si un scénario échoue. Durée : une quinzaine de minutes.
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../../.." && pwd)"
cd "$ROOT" || exit 1
export NODE_PATH="${NODE_PATH:-/tmp/pt/node_modules}" SHOT_DIR="${SHOT_DIR:-/tmp/shots}"
mkdir -p "$SHOT_DIR"
node tests/cv-studio/e2e/browser/server.cjs > /tmp/ph-bench.log 2>&1 &
SRV=$!
trap 'kill "$SRV" 2>/dev/null' EXIT
sleep 2
FAIL=0
for t in sections letter-editor align ai-wrap follow delete-confirm portfolio-delete hover-controls placement save-dialog signature-dialog ai-suggest import-photo \
         language-switch patch-fidelity patch-security latency mobile-preview import-mobile levels cvlist pubbanner letterlist tabbar; do
  echo "=== $t"
  out="$(timeout 250 node "tests/cv-studio/e2e/browser/$t.cjs" 2>&1)"
  echo "$out" | grep -E "✘|réussis|ok,|Error" | tail -8
  # trois formats de bilan coexistent : « N réussis, 0 échoués », « N réussis, 0 échecs » et « N ok, 0 échec(s) »
  echo "$out" | grep -qE " 0 (échoués|échecs|échec\(s\))" || FAIL=1
done
exit $FAIL
