#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
[[ -f .env ]] || ./setup.sh
php -S localhost:8080 -t public
