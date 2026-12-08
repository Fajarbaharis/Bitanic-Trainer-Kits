#!/usr/bin/env bash
# Automatically merge open green PRs targeting 'development'.
# Enforces automated QC: PR merges ONLY if all CI/CD quality gates have passed 100%.
set -euo pipefail

cd "$(git rev-parse --show-toplevel)"

echo "=== Memeriksa Seluruh Pull Request Terbuka di JexyDev/Bitanic ==="
open_prs=$(gh pr list --state open --json number,title,headRefName,baseRefName,author --jq '.[] | "\(.number)\t\(.headRefName)\t\(.baseRefName)\t\(.author.login)\t\(.title)"' 2>/dev/null || echo "")

if [ -z "$open_prs" ]; then
  echo "✔ Tidak ada PR yang sedang terbuka."
  exit 0
fi

merged_count=0
pending_count=0
failing_count=0

while IFS=$'\t' read -r pr_number pr_branch pr_base pr_author pr_title; do
  [ -z "$pr_number" ] && continue
  echo "-----------------------------------------------------------------"
  echo "🔍 Memeriksa PR #$pr_number: '$pr_title' (oleh $pr_author, branch: $pr_branch -> $pr_base)..."

  # Promosi ke staging atau main memerlukan peninjauan manual (QC / Pimpinan)
  if [[ "$pr_base" == "main" || "$pr_base" == "staging" ]]; then
    echo "  🛡️ PR menuju '$pr_base' memerlukan approval manual (QC / Pimpinan). Dilewati dari auto-merge."
    continue
  fi

  # Ambil data checks rollup dan mergeable
  json=$(gh pr view "$pr_number" --json statusCheckRollup,mergeable 2>/dev/null || echo "{}")
  mergeable=$(echo "$json" | jq -r '.mergeable // "UNKNOWN"')

  if [ "$mergeable" = "CONFLICTING" ]; then
    echo "  ✖ PR memiliki konflik merge. Perlu rebase manual."
    failing_count=$((failing_count + 1))
    continue
  fi

  # Analisis status seluruh check run
  checks=$(echo "$json" | jq -c '.statusCheckRollup[]? // empty')
  
  if [ -z "$checks" ]; then
    echo "  ⏳ Belum ada checks yang berjalan untuk PR ini."
    pending_count=$((pending_count + 1))
    continue
  fi

  total_checks=0
  success_checks=0
  failed_checks=0
  pending_checks=0

  while read -r check; do
    [ -z "$check" ] && continue
    total_checks=$((total_checks + 1))
    status=$(echo "$check" | jq -r '.status // ""')
    conclusion=$(echo "$check" | jq -r '.conclusion // ""')

    if [ "$status" != "COMPLETED" ]; then
      pending_checks=$((pending_checks + 1))
    elif [[ "$conclusion" == "SUCCESS" || "$conclusion" == "SKIPPED" || "$conclusion" == "NEUTRAL" ]]; then
      success_checks=$((success_checks + 1))
    else
      failed_checks=$((failed_checks + 1))
    fi
  done <<< "$checks"

  echo "  📊 Status checks: $success_checks/$total_checks lulus, $pending_checks tertunda, $failed_checks gagal."

  if [ "$failed_checks" -gt 0 ]; then
    echo "  ✖ Ada $failed_checks check yang gagal. Tidak dapat dimerge otomatis (QC CI/CD memblokir)."
    failing_count=$((failing_count + 1))
    continue
  fi

  if [ "$pending_checks" -gt 0 ]; then
    echo "  ⏳ Masih ada $pending_checks check yang sedang berjalan. Menunggu selesai."
    pending_count=$((pending_count + 1))
    continue
  fi

  if [ "$total_checks" -gt 0 ] && [ "$failed_checks" -eq 0 ] && [ "$pending_checks" -eq 0 ]; then
    echo "  🚀 SEMUA CHECKS LULUS (Automated QC Green)! Melakukan merge ke $pr_base..."
    
    # Lindungi cabang abadi (development, staging, main) agar tidak terhapus
    if [[ "$pr_branch" == "development" || "$pr_branch" == "staging" || "$pr_branch" == "main" ]]; then
      merge_cmd=(gh pr merge "$pr_number" --squash)
    else
      merge_cmd=(gh pr merge "$pr_number" --squash --delete-branch)
    fi

    if "${merge_cmd[@]}"; then
      echo "  ✔ BERHASIL dimerge: PR #$pr_number"
      merged_count=$((merged_count + 1))
    else
      echo "  ✖ Gagal melakukan merge untuk PR #$pr_number"
    fi
  fi
done <<< "$open_prs"

echo "================================================================="
echo "Ringkasan: $merged_count PR berhasil dimerge, $pending_count tertunda, $failing_count gagal/konflik."
