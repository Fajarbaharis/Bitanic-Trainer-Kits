#!/usr/bin/env bash
# Run the same gates as CI locally before opening a PR.
# Usage: ./scripts/pre-pr-check.sh [--with-postgres]
set -euo pipefail
cd "$(git rev-parse --show-toplevel)"

branch=$(git rev-parse --abbrev-ref HEAD)
if [[ "$branch" == "main" || "$branch" == "staging" || "$branch" == "development" ]]; then
  echo "✖ Anda berada di branch terlindungi '$branch'. Pindah ke branch kerja Anda dulu (mis. feature/<topik>)." >&2
  exit 1
fi

git fetch origin --quiet

base_branch="development"
if ! git show-ref --verify --quiet "refs/remotes/origin/development"; then
  base_branch="main"
fi

behind=$(git rev-list --count "HEAD..origin/$base_branch" 2>/dev/null || echo 0)
if [ "$behind" -gt 0 ]; then
  echo "✖ Branch tertinggal $behind commit dari origin/$base_branch. Jalankan: ./scripts/dev-sync.sh" >&2
  exit 1
fi

echo "→ [1/4] Pint (PSR-12 style check)"
./vendor/bin/pint --test

echo "→ [2/4] Composer audit (vulnerability check)"
composer audit --locked --no-interaction

echo "→ [3/4] Build frontend (Vite + Tailwind v4)"
npm run build >/dev/null

echo "→ [4/4] PHPUnit (SQLite test suite)"
php artisan test --exclude-group=external-asset

if [ "${1:-}" = "--with-postgres" ]; then
  echo "→ [+] PHPUnit (PostgreSQL bitanic_test suite)"
  php artisan test --env=pgsql_testing --exclude-group=external-asset
fi

echo "✔ Semua gate lokal lulus. Push: git push -u origin $branch  lalu buka PR (gh pr create --base $base_branch --fill)."
