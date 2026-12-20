#!/usr/bin/env bash
# Uploads the theme and plugin to the site's public_html over Hostinger's
# file upload (TUS) endpoint. Get the three values from hPanel's API or the
# Hostinger MCP tool "Generate upload URL":
#   TUS_URL=... TUS_AUTH=... TUS_REST=... scripts/upload.sh [--first-run]
set -euo pipefail
cd "$(dirname "$0")/.."

: "${TUS_URL:?}" "${TUS_AUTH:?}" "${TUS_REST:?}"

upload() {
  local file="$1" target="$2" size
  size=$(wc -c < "$file")
  curl -sS --fail -o /dev/null -X POST "$TUS_URL/$target?override=true" \
    -H "X-Auth: $TUS_AUTH" -H "X-Auth-Rest: $TUS_REST" -H "Tus-Resumable: 1.0.0" \
    -H "Upload-Length: $size" -H "Upload-Offset: 0"
  if [ "$size" -gt 0 ]; then
    curl -sS --fail -o /dev/null -X PATCH "$TUS_URL/$target?override=true" \
      -H "X-Auth: $TUS_AUTH" -H "X-Auth-Rest: $TUS_REST" -H "Tus-Resumable: 1.0.0" \
      -H "Content-Type: application/offset+octet-stream" -H "Upload-Offset: 0" \
      --data-binary "@$file"
  fi
  echo "  $target"
}

echo "Theme"
find theme/rated -type f | sort | while read -r file; do
  upload "$file" "wp-content/themes/${file#theme/}"
done

echo "Plugin"
find plugin/rated-core -type f | sort | while read -r file; do
  upload "$file" "wp-content/plugins/${file#plugin/}"
done

if [ "${1:-}" = "--first-run" ]; then
  echo "First run"
  upload deploy/rated-activate.php wp-content/mu-plugins/rated-activate.php
fi
