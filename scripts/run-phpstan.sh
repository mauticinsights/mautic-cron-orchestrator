#!/usr/bin/env bash
# Pick neon: Mautic checkout → phpstan.mautic.neon; standalone GH CI → phpstan.neon.dist.
set -euo pipefail
PLUGIN_DIR="$(cd "$(dirname "$0")/.." && pwd)"
MAUTIC_ROOT="$(cd "${PLUGIN_DIR}/../.." && pwd)"
CONFIG="${PLUGIN_DIR}/phpstan.neon.dist"

if [[ -x "${MAUTIC_ROOT}/bin/phpstan" && -d "${MAUTIC_ROOT}/app" ]]; then
  CONFIG="${PLUGIN_DIR}/phpstan.mautic.neon"
fi

exec bash "${PLUGIN_DIR}/scripts/run-tool.sh" phpstan analyse -c "${CONFIG}" --no-progress --memory-limit=1G
