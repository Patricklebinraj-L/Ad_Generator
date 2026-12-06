#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
[[ -f .env ]] || ./setup.sh
mkdir -p storage/cache storage/uploads storage/logs
php cron/worker.php loop > storage/logs/local-worker.log 2>&1 &
worker_pid=$!
trap 'kill "$worker_pid" 2>/dev/null || true' EXIT
php -d "session.save_path=$PWD/storage/cache" -d "upload_tmp_dir=$PWD/storage/uploads" -S localhost:8080 -t public
