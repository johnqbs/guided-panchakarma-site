#!/usr/bin/env bash
# Replaces the [FINAL-DOMAIN] placeholder everywhere it appears.
#   bash scripts/set-domain.sh guidedpanchakarma.com
# Give the bare host name (no https://, no trailing slash). If the site lives in
# a subfolder, include it: example.com/retreat
set -euo pipefail
cd "$(dirname "$0")/.."
host="${1:?usage: set-domain.sh example.com}"
host="${host#https://}"; host="${host#http://}"; host="${host%/}"
files=$(grep -rl --exclude-dir=scripts --exclude='*.md' '\[FINAL-DOMAIN\]' . || true)
[ -n "$files" ] || { echo "No [FINAL-DOMAIN] placeholders left."; exit 0; }
for f in $files; do
  sed -i.bak "s#\[FINAL-DOMAIN\]#${host}#g" "$f" && rm -f "$f.bak"
  echo "updated $f"
done
echo "Now check .htaccess (hostname rule) and config.php (FROM_EMAIL) by hand."
