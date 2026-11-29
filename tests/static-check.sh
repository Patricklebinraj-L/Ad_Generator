#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
find "$ROOT" -name '*.php' -print0 | while IFS= read -r -d '' file; do php -l "$file"; done
node --check "$ROOT/public/assets/js/app.js"
echo "Static checks passed. Runtime integration tests require configured PDO, database, and provider credentials."
