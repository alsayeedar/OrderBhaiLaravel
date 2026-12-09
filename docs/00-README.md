# OrderBhai: Build Guide for the AI Coding Agent

OrderBhai is a multi-tenant SaaS web application built with Laravel. It helps Bangladeshi Facebook and Instagram sellers (F-commerce) manage orders, couriers, and cash-on-delivery (COD) collections from one dashboard. Each seller gets a private workspace, a subscription plan, and role-based team access.

This folder is the complete specification. Build it **phase by phase**, in order. Do not skip ahead.

## Files (read in this order)

| File | What it contains |
|---|---|
| `00-README.md` | This file: how to work, hard rules, starter prompt |
| `01-product-overview.md` | Problem, users, roles and permissions, scope, demo story |
| `02-architecture.md` | Stack, packages, folder structure, multi-tenancy code, services |
| `03-database.md` | Every table, column, index, relationship, and seed data |
| `04-business-rules.md` | Order lifecycle, stock, plan limits, courier layer, COD, metrics |
| `05-ui-design-guide.md` | Black-and-white flat design system, components, page layouts |
| `06-phases.md` | Six build phases with tasks and acceptance criteria |
| `07-testing-deployment-demo.md` | Tests, deployment, demo script, submission checklist |
| `08-landing-page-design.md` | Landing page: structure, copy, interactive hero demo, plans, SEO |

Put this folder in the Laravel project as `docs/` so every file stays available while building.

## Starter prompt (paste this into the agent)

```
You are building OrderBhai, a multi-tenant Laravel SaaS for Bangladeshi F-commerce sellers.
The full specification is in the docs/ folder. Read every file in order, 00 to 08,
before writing any code. Then start with Phase 0 in docs/06-phases.md.

Rules:
- Work one phase at a time. At the end of each phase, run migrations, seeders and tests,
  then reply with: what you built, files changed, tests run, and anything you skipped
  or are unsure about. Wait for my approval before starting the next phase.
- Follow docs/05-ui-design-guide.md exactly. The UI is strictly black and white, flat,
  with NO shadows, NO gradients and NO colors.
- Every tenant-owned query must be tenant-scoped. Never trust a tenant_id from the request.
- If the spec is unclear or two files disagree, ask me instead of guessing.
```

## Working agreements

1. Build in the phase order given in `06-phases.md`. Each phase ends in a working, demoable app.
2. Commit after every completed task with a clear message (`feat: order status transitions`).
3. Write the tests listed for each phase in the same phase, not at the end.
4. Use only the packages listed in `02-architecture.md`. If another package seems necessary, explain why and ask first.
5. Keep controllers thin. Put business logic in service classes and validation in Form Requests.
6. Keep the seeded demo data working at all times, because the demo depends on it.
7. Never hard-code secrets. Use `.env` and `config/`.
8. When a feature depends on an external API (couriers, payments, SMS), build the mock version first and keep the real one behind the same interface.

## Hard rules (never break these)

- **Tenant isolation:** a user from one shop must never see, edit, or count another shop's data. This is covered by automated tests that must always pass.
- **Money:** store as `decimal(12,2)` in BDT. Never use floats. Display with the `৳` symbol and thousands separators.
- **Status changes** go only through `OrderService`, which enforces the allowed transitions and stock rules.
- **Plan limits** are enforced on the server, not only in the UI.
- **UI:** monochrome, flat, no shadows. See `05-ui-design-guide.md`.
- **Phone numbers** are normalized to the Bangladeshi format `01XXXXXXXXX` before saving.

## Definition of done (every phase)

- All tasks in the phase are implemented.
- Acceptance criteria in `06-phases.md` pass.
- `php artisan migrate:fresh --seed` works from scratch.
- `php artisan test` is green.
- No `shadow`, `gradient`, or color utilities exist in the views (see the QA check in `05-ui-design-guide.md`).
- The pages work on a 375px-wide phone screen.
- A short summary is written for the human reviewer.
