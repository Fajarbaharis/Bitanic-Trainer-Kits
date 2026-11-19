---
name: bitanic-backend-dev
description: >-
  Use this skill when developing or modifying backend features in Bitanic, including Controllers,
  Actions, Services, Models, Migrations, Policies, and PHPUnit Feature/Unit tests. Enforces
  3-tier modular architecture and strict fail-closed school tenancy.
---

# Bitanic Backend Development Skill

## Architecture Patterns
- **Controllers**: Thin controllers only. Validate input via `FormRequest` and immediately delegate business logic to Actions or Services.
- **Actions**: Single-responsibility domain actions located in `app/Actions/<Domain>/<ActionName>Action.php`.
- **Services**: Complex aggregations, threshold evaluations, or hardware resolvers in `app/Services/<Domain>/`.
- **Models**: Explicit `$fillable`, explicit `$casts`, typed Eloquent relationships. No loose mass-assignment.
- **Migrations**: Additive migrations only. Must include composite indexes (e.g. `['school_id', 'created_at']`, `['device_id', 'recorded_at']`) and strict foreign keys. Never `DROP` or `TRUNCATE` tables.

## Strict Multi-Tenancy (Fail-Closed Zero IDOR)
- Every query touching school data **must** be scoped by `school_id`.
- Never trust `school_id` from client request payloads unless the actor is an authenticated `superuser`.
- Non-superuser users without a valid `school_id` or whose school is inactive must fail closed (HTTP 403 or redirect).
- Always write Feature tests verifying that cross-school queries return 403 or 404.

## Testing & Quality Assurance
- Run `./vendor/bin/pint --test` on all modified PHP files.
- Write tests in `tests/Feature/<Domain>/` for happy path, validation failures, and cross-school access denial.
- Run `php artisan test` before opening any PR.
