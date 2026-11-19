# Bitanic Collaboration Rules

These apply to every contributor and every agent working in this repository.

1. Never commit or push to `main` or `staging`. Work on `feature|fix|chore|docs|refactor|test|hotfix/<topic>` and open a PR. Only the owner merges.
2. Start every task from the latest `origin/main` (`./scripts/dev-sync.sh feature/<topic>`).
3. One logical change per commit, Conventional Commits, explicit `git add <files>`; never `git add .` / `git add -A` unreviewed.
4. No AI attribution in commits or PR descriptions. No force-push, no history rewrite, no `--no-verify`.
5. Never delete files, directories, branches, or database tables without explicit owner confirmation.
6. Never commit `.env`, keys, dumps, or `upi-edge/`. Secrets stay out of code and logs.
7. Run `./scripts/pre-pr-check.sh` before opening a PR. Fill every item of the PR template.
8. Preserve fail-closed `school_id` tenancy and the telemetry provenance and hardware ACK rules from `AGENTS.md`.
9. Use the skills in `.agents/skills/`: `bitanic-contributor-workflow`, `bitanic-pr-review` (owner), `bitanic-security-hygiene`.
