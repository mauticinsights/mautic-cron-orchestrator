#!/usr/bin/env bash
set -euo pipefail
PLUGIN_DIR="$(cd "$(dirname "$0")/.." && pwd)"
cd "${PLUGIN_DIR}"
mkdir -p .rector-cache
RECTORYES=()
for name in Command Config Controller Entity EventListener Form Integration Migrations Model Repository Service Tests/Unit Tests/Functional; do
  if [[ -e "${PLUGIN_DIR}/${name}" ]]; then
    RECTORYES+=("${PLUGIN_DIR}/${name}")
  fi
done
BIN=""
if [[ -x ../../bin/rector ]]; then
  BIN=../../bin/rector
elif [[ -x vendor/bin/rector ]]; then
  BIN=vendor/bin/rector
else
  echo "rector binary not found" >&2
  exit 1
fi
exec "${BIN}" process --ansi --config "${PLUGIN_DIR}/rector.php" "${RECTORYES[@]}"
