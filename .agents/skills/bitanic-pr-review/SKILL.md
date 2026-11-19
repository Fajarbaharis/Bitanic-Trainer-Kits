---
name: bitanic-pr-review
description: >-
  Use this skill when the repository owner asks to review, analyze, approve, or merge a Bitanic pull
  request from a contributor. It gives a security-first review checklist and the merge procedure.
---

# Bitanic PR Review (owner)

## 1. Triage
1. List open PRs: `gh pr list`. Open one: `gh pr view <n>` and `gh pr diff <n>`.
2. Check CI: `gh pr checks <n>`. `CI Gate` and the secret scan must be green. Never merge on red.
3. Check scope: one logical change, the title is Conventional Commits, the PR template is filled in.

## 2. Security-first checklist
- **Secrets**: no keys, tokens, `.env`, dumps in the diff. Look at `config/`, seeders, and tests too.
- **Tenancy/IDOR**: every new query/route is scoped by `school_id`; a policy or test proves cross-school access is denied.
- **AuthZ**: new routes carry `auth` and `role:` middleware that matches the RBAC matrix in `docs/03_MATRIKS_ROLE_DAN_HAK_AKSES_RBAC.md`.
- **Input**: validation via FormRequest; no raw SQL with interpolation; no `{!! !!}` on user data.
- **Telemetry**: provenance (`hardware|simulation|fixture`) preserved; only authenticated device ingest updates `last_seen_at`.
- **Hardware**: no UI or endpoint claims actuation success without a device ACK.
- **Migrations**: additive; no `DROP`/`TRUNCATE` on telemetry; indexes and FKs present.
- **Workflows/hooks/deps**: any change to `.github/`, `.githooks/`, `composer.json`, `package.json` needs extra scrutiny (supply chain).
- **Tests**: new behavior has Feature/Unit tests, including denial paths.

## 3. Optional local verification
`gh pr checkout <n>` then `./scripts/pre-pr-check.sh --with-postgres`. Return with `git switch main`.

## 4. Decide
- Request changes: `gh pr review <n> --request-changes -b "<specific, actionable feedback>"`
- Approve: `gh pr review <n> --approve`
- Merge (squash keeps `main` linear): `gh pr merge <n> --squash --delete-branch`
  Use a Conventional Commits title and no AI attribution. Deleting the merged PR branch is part of the merge flow, but ask before deleting anything else.

## 5. After merge
Tell contributors to run `./scripts/dev-sync.sh` before their next task. For deploys, merge `main` into `staging` via a PR; the deploy workflow runs after CI passes.
