#!/usr/bin/env bash
# Run Mautic root Rector only on this plugin's source dirs (never the whole app/plugins tree).
set -euo pipefail
PLUGIN_DIR="$(cd "$(dirname "$0")/.." && pwd)"
MAUTIC_ROOT="$(cd "${PLUGIN_DIR}/../.." && pwd)"
PLUGIN_NAME="$(basename "${PLUGIN_DIR}")"

if [[ ! -x "${MAUTIC_ROOT}/bin/rector" ]]; then
  echo "Mautic bin/rector not found at ${MAUTIC_ROOT}/bin/rector" >&2
  exit 1
fi

cd "${MAUTIC_ROOT}"
paths=()
for name in Command Config Controller DependencyInjection Entity EventListener Form Integration Migrations Model Repository Service Tests/Unit Tests/Functional; do
  if [[ -e "plugins/${PLUGIN_NAME}/${name}" ]]; then
    paths+=("plugins/${PLUGIN_NAME}/${name}")
  fi
done
if [[ ${#paths[@]} -eq 0 ]]; then
  echo "No rector paths found for ${PLUGIN_NAME}" >&2
  exit 1
fi

printf 'Rector paths (%d):\n' "${#paths[@]}" >&2
printf '  %s\n' "${paths[@]}" >&2

exec bin/rector process --ansi --config rector.php "${paths[@]}" "$@"
