#!/usr/bin/env bash
# Run Codeception acceptance for this plugin (same pattern as LeuchtfeuerSIEMLoggingBundle).
# Invoke via `ddev composer e2e` / `composer e2e` from the plugin dir — already inside the web container when using ddev.
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PLUGIN_DIR="$(cd "${SCRIPT_DIR}/../.." && pwd)"
MAUTIC_ROOT="$(cd "${PLUGIN_DIR}/../.." && pwd)"

if [[ ! -x "${MAUTIC_ROOT}/bin/codecept" ]]; then
  echo "Skipping e2e: ${MAUTIC_ROOT}/bin/codecept not found." >&2
  exit 0
fi

cd "${MAUTIC_ROOT}"

# Live DDEV site (not APP_ENV=test). Do not leave KERNEL_CLASS=AppTestKernel from other suites.
unset KERNEL_CLASS || true

exec bin/codecept run acceptance -c plugins/MauticCronOrchestratorBundle/codeception.yml "$@"
