#!/usr/bin/env bash
# Run the same gates as CI locally before opening a PR.
# Usage: ./scripts/pre-pr-check.sh [--with-postgres]
set -euo pipefail
cd "$(git rev-parse --show-toplevel)"

branch=$(git rev-parse --abbrev-ref HEAD)
if [[ "$branch" == "main" || "$branch" == "staging" ]]; then
  echo "✖ Anda berada di '$branch'. Pindah ke branch kerja Anda dulu." >&2
  exit 1
fi

git fetch origin --quiet
behind=$(git rev-list --count HEAD..origin/main)
if [ "$behind" -gt 0 ]; then
  echo "✖ Branch tertinggal $behind commit dari origin/main. Jalankan: ./scripts/dev-sync.sh" >&2
  exit 1
fi

echo "→ [1/4] Pint"
./vendor/bin/pint --test

echo "→ [2/4] Composer audit"
composer audit --locked --no-interaction

echo "→ [3/4] Build frontend"
npm run build >/dev/null

echo "→ [4/4] PHPUnit (SQLite)"
php artisan test --exclude-group=external-asset

if [ "${1:-}" = "--with-postgres" ]; then
  echo "→ [+] PHPUnit (PostgreSQL bitanic_test)"
  php artisan test --env=pgsql_testing --exclude-group=external-asset
fi

echo "✔ Semua gate lokal lulus. Push: git push -u origin $branch  lalu buka PR (gh pr create --fill)."
