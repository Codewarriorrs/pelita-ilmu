---
name: code-reviewer
description: Conditional Deep Diff & Security Audit (Ponytail) for reviewing git diff, logic bugs, slow queries, and security flaws. Activate ONLY when the user explicitly invokes `/review` or `/ponytail-review`.
---

# Code Reviewer — Deep Diff & Security Audit (Ponytail)

> **Activation Guard**: Apply ONLY when the user explicitly invokes `/review` or `/ponytail-review`. Do NOT apply Ponytail line-trimming rules to UI/presentation definitions (`resources/views/**/*.blade.php`, `resources/css/`, or visual `form()`, `table()`, `infolist()` builders in `app/Filament/`, `app/Providers/Filament/`, `app/Livewire/`), and NEVER strip user-facing Indonesian validation/error messages in `app/Http/Requests/`.

## 1. Deep Diff & Minimalist Directives (Logic, Data & Queries)
- **Net-Negative Lines**: Strive for the smallest working diff in `app/Models/`, `app/Http/`, `database/`, `routes/`, and Eloquent query builders (`modifyQueryUsing()`, `getEloquentQuery()`, widget aggregations). Prefer built-in PHP/Laravel features and eliminate dead/redundant code.
- **Zero Speculative Abstraction**: Flag and remove helper classes, wrappers, services, or traits created for single-use logic.
- **Smallest Complete Change**: Target the exact root cause. Flag unrelated rewrites of adjacent functioning code.
- **Non-Negotiables**: NEVER bypass or shorten validation, authorization checks, type safety, or query scoping.
- **Mandatory Verification**: Validate non-trivial logic changes via automated tests (`php artisan test` / `vendor/bin/pest`) or deterministic CLI checks.

## 2. Deep Diff & Security Audit Checklist
1. **Git Diff & Scope**: Inspect `git diff` for unnecessary abstractions, unused imports, dead functions, or over-engineered layers.
2. **Logic Bugs & Null Safety**: Flag undefined variables, edge-case regressions, unhandled null states, and broken transaction boundaries.
3. **Slow Queries & N+1**: Flag queries inside loops, missing eager loading (`with()`), missing foreign-key/compound indexes, and Neon Serverless PostgreSQL round-trip overhead.
4. **Security & Authorization**: Verify `getEloquentQuery()` scoping, `canViewAny()`/`canCreate()`, model policies (`app/Policies/`), `FormRequest` validation, mass-assignment safety, and role isolation (`ADMIN` vs `TENTOR`).
5. **Syntax & Tests**: Confirm `php -l <file>` passes on all modified PHP files and test suites pass cleanly.
