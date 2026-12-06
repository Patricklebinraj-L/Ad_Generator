#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
if [[ ! -f .env ]]; then
  cp .env.example .env
  appkey="$(openssl rand -hex 32)"
  tokenkey="$(openssl rand -base64 32)"
  sed -i "s/replace-with-64-character-random-secret/${appkey}/" .env
  sed -i "s|replace-with-base64-32-byte-key|${tokenkey}|" .env
  echo "Created .env with generated secrets. Review database and OAuth/AI settings before starting."
else
  echo ".env already exists; leaving it unchanged."
fi
mkdir -p storage/generated-images storage/logs storage/cache storage/uploads
chmod 750 storage storage/logs storage/cache storage/uploads storage/generated-images
