#!/usr/bin/env bash
# Prefer Mautic root tool binaries when this plugin lives under plugins/; otherwise vendor/bin (GitHub CI).
set -euo pipefail
PLUGIN_DIR="$(cd "$(dirname "$0")/.." && pwd)"
MAUTIC_ROOT="$(cd "${PLUGIN_DIR}/../.." && pwd)"
TOOL="${1:?tool name required (phpstan|phpunit|php-cs-fixer)}"
shift

if [[ -x "${MAUTIC_ROOT}/bin/${TOOL}" && -d "${MAUTIC_ROOT}/app" ]]; then
  exec "${MAUTIC_ROOT}/bin/${TOOL}" "$@"
fi

if [[ -x "${PLUGIN_DIR}/vendor/bin/${TOOL}" ]]; then
  exec "${PLUGIN_DIR}/vendor/bin/${TOOL}" "$@"
fi

echo "Neither ${MAUTIC_ROOT}/bin/${TOOL} nor ${PLUGIN_DIR}/vendor/bin/${TOOL} found." >&2
exit 1
