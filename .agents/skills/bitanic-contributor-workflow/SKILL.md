---
name: bitanic-contributor-workflow
description: >-
  Use this skill when a Bitanic contributor (not the repository owner) starts a task, wants to
  update their local project, create a branch, commit, push, or open a pull request. It enforces
  the pull-latest, own-branch, PR flow where only the owner reviews and merges into main.
---

# Bitanic Contributor Workflow

The owner (`@JexyDev`) is the only person who merges into `main`. Contributors never push to `main` or `staging`.

## 1. First time only
1. Clone: `git clone https://github.com/JexyDev/Bitanic.git && cd Bitanic`
2. Run [setup-dev.sh](../../../scripts/setup-dev.sh). It enables the git hooks and creates `.env` from `.env.example`.
3. `composer install && npm ci && php artisan key:generate`

## 2. Every task
1. Get the latest code and a fresh branch from `origin/main`:
   `./scripts/dev-sync.sh feature/<topic>` (names: `feature|fix|chore|docs|refactor|test|hotfix/<lowercase-topic>`).
2. Work in small steps. One logical change per commit, Conventional Commits (`feat(scope): message`).
   Stage files explicitly with `git add <file...>`. Never `git add .` or `git add -A` without reviewing `git status`.
3. Keep the branch current while working: `./scripts/dev-sync.sh` (merges `origin/main` into your branch).
4. Before the PR run [pre-pr-check.sh](../../../scripts/pre-pr-check.sh). Add `--with-postgres` when you touched
   tenancy, scheduling, locking, or migrations. All gates must pass.
5. Push your branch: `git push -u origin feature/<topic>`
6. Open the PR against `main`: `gh pr create --fill`, then complete every item of the PR template.
7. Wait for the owner's review. Address comments with new commits on the same branch. Do not force-push.
8. After the owner merges, run `./scripts/dev-sync.sh` on `main` (`git switch main && ./scripts/dev-sync.sh`) before the next task.

## 3. Hard rules
- No direct pushes to `main` or `staging`, no force-push, no history rewrite.
- No `.env`, keys, tokens, DB dumps, or `upi-edge/` in commits. The pre-commit hook and CI (gitleaks) block these.
- No AI attribution (`Co-Authored-By`, "Generated with") in commits or PR text.
- Every query is scoped by `school_id`. Hardware actuation stays simulation-only without a device ACK.
- Never delete files, branches, or tables without the owner's explicit confirmation.
- UI work: one page per PR, screenshots at 390/768/1440/1920, and the page must not be redesigned without owner direction.

## 4. If something goes wrong
- Hook rejects a commit: read the message, fix the cause. Do not bypass with `--no-verify`.
- Merge conflict on sync: resolve, `git add <file>`, `git commit`. Ask the owner if unsure which side wins.
- Secret committed by mistake: stop, do not push. If already pushed, tell the owner immediately so the secret is rotated.
