#!/usr/bin/env bash
# Pull the latest main and start (or refresh) your own work branch.
# Usage:
#   ./scripts/dev-sync.sh feature/nama-topik     # buat branch baru dari main terbaru
#   ./scripts/dev-sync.sh                        # perbarui branch aktif dengan main terbaru
set -euo pipefail
cd "$(git rev-parse --show-toplevel)"

target="${1:-}"
current=$(git rev-parse --abbrev-ref HEAD)

if [ -n "$(git status --porcelain)" ]; then
  echo "✖ Ada perubahan yang belum di-commit. Commit atau stash dulu." >&2
  exit 1
fi

if [ -n "$target" ] && ! echo "$target" | grep -qE '^(feature|fix|chore|docs|refactor|test|hotfix)/[a-z0-9._-]+$'; then
  echo "✖ Nama branch harus: feature|fix|chore|docs|refactor|test|hotfix/<topik-huruf-kecil>" >&2
  exit 1
fi

echo "→ Mengambil update terbaru dari origin…"
git fetch origin --prune

if [ -n "$target" ]; then
  if git show-ref --verify --quiet "refs/heads/$target"; then
    echo "✖ Branch lokal '$target' sudah ada. Pilih nama lain atau: git switch $target" >&2
    exit 1
  fi
  git switch -c "$target" origin/main
  git branch --unset-upstream 2>/dev/null || true
  echo "✔ Branch '$target' dibuat dari origin/main terbaru."
  echo "  Kerjakan, commit (Conventional Commits), lalu: ./scripts/pre-pr-check.sh && git push -u origin $target"
  exit 0
fi

if [ "$current" = "main" ]; then
  git pull --ff-only origin main
  echo "✔ main diperbarui."
else
  echo "→ Menggabungkan origin/main ke '$current'…"
  git merge --no-edit origin/main || {
    echo "✖ Konflik. Selesaikan konflik, lalu 'git add <file>' dan 'git commit'." >&2
    exit 1
  }
  echo "✔ '$current' sudah mutakhir dengan origin/main."
fi
