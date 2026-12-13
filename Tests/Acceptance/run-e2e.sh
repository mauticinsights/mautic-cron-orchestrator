#!/usr/bin/env bash
set -euo pipefail
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PLUGIN_DIR="$(cd "${SCRIPT_DIR}/../.." && pwd)"
MAUTIC_ROOT="$(cd "${PLUGIN_DIR}/../.." && pwd)"
cd "${MAUTIC_ROOT}"

if command -v ddev >/dev/null 2>&1 && ddev describe >/dev/null 2>&1; then
  if ! ddev exec true >/dev/null 2>&1; then
    echo "Skipping e2e: ddev cannot reach Docker." >&2
    exit 0
  fi
  exec ddev exec bash -lc 'unset KERNEL_CLASS; bin/codecept run acceptance -c plugins/MauticCronOrchestratorBundle/codeception.yml '"$(printf '%q ' "$@")"
fi

if [[ ! -x bin/codecept ]]; then
  echo "Skipping e2e: bin/codecept not found." >&2
  exit 0
fi
unset KERNEL_CLASS || true
exec bin/codecept run acceptance -c plugins/MauticCronOrchestratorBundle/codeception.yml "$@"
