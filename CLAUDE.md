# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

JSON REST API (Laravel 13 / PHP 8.4) for LegumexApps' agricultural operations module ("agricola"): fincas, lotes, crops, CDPs (plantation controls), weekly plans and the tasks/employees/supplies attached to them, plus Excel reports. Deployed to AWS Lambda via Laravel Vapor. There is no meaningful frontend — Vite/Tailwind are leftover skeleton.

Domain vocabulary is Spanish and leaks into DB tables and columns while class names are English. Expect mismatches: `Task` → table `tareas`, `WeeklyPlanTask` → `task_weekly_plans`, `WeeklyPlanTaskInsumo` → `task_insumos`, `Cdp` → `plantation_controls`, `WeeklyPlanTaskCrop` → `task_crop_weekly_plans`, `WeeklyPlanTaskCropEmployee` → `employee_task_crops`, `WeeklyPlanTaskEmployeePayment` → `employee_payment_weekly_summaries`. Always check `$table` and `#[Fillable]` on the model rather than inferring. User-facing messages (API `message`, validation `messages()`, code comments in newer files) are Spanish.

`docs/frontend/tareas-cosecha.md` is the frontend integration guide for the crop-task module (states, endpoints, calc engine, 406 messages). Keep it in sync when touching `WeeklyPlanTaskCrop*`.

## Commands

```bash
composer setup            # install, .env, key, migrate, npm build
composer dev              # serve + queue:listen + vite concurrently
composer test             # config:clear then php artisan test (Pest)
php artisan test --filter=SomeTest    # single test
./vendor/bin/pest tests/Feature/X.php # single file
./vendor/bin/pint          # format (no pint.json; Laravel preset)
php artisan migrate
```

Tests run on in-memory SQLite (`phpunit.xml`); local/prod is MySQL. `RefreshDatabase` is commented out in `tests/Pest.php`. The suite is currently only the Laravel skeleton examples.

Deploy: push to `main` triggers `.github/workflows/vapor-deploy.yml` → `vapor deploy production`. `vapor.yml` defines `production` and `staging`.

## Architecture

**Controller → Interface → Service → Eloquent.** Every domain entity has this four-part set, and adding an entity means adding all four plus registration:

1. `app/Interfaces/<Area>/XServiceInterface.php`
2. `app/Services/<Area>/XService.php` — implements it, marks overrides with `#[Override]`, throws `App\Errors\*`
3. `app/Providers/<Area>/XServiceProvider.php` — a whole provider class whose only job is one `$this->app->bind(Interface::class, Service::class)`
4. register the provider in `bootstrap/providers.php`

Services are injected **as method parameters on controller actions**, not via constructor:

```php
public function index(Request $request, FincaServiceInterface $service) { ... }
```

Areas are `Agricola` (the bulk), `Auth`, `Users`, `Permissions`, `Employees`.

**Controllers stay thin and uniform.** Every action is `try { ... return ResponseHandler::success($data, 'Mensaje', 200); } catch (\Throwable $th) { return ResponseHandler::error($th); }`. No business logic in controllers.

**Errors → status codes.** Services throw `App\Errors\{NotFoundError, BadRequestError, NotAcceptable}`, all extending the abstract `ApiException` with `getStatusCode()`. `ResponseHandler::error()` reads that code; anything else becomes 500. To add a status code, add an `ApiException` subclass — don't return responses from services.

**Response envelope** is always `{statusCode, message, data}`. `ResponseHandler::success()` has one special case: if the resolved resource is an array containing a `data` key plus other keys, those siblings are hoisted to the top level. That's how paginated endpoints work — `PaginatedXResource` returns `['data' => ..., 'total', 'currentPage', 'lastPage']` and those land next to `data`, not inside it. Pagination is opt-in per request via `?limit=`; controllers pick `PaginatedXResource` vs `XResource::collection()` on that.

**Multi-step domain operations live in `app/Actions/`** as single-`execute()` classes (`CloseWeeklyPlanTaskAction`, `CalculateWeeklyPlanTaskCropPaymentsAction`, `ExplodeCdpTasksAction`, `ConfirmDraftWeeklyPlan`). Single-action controllers (`__invoke`) exist too: `RecalculateTask`, `GetFincaEmployees`.

## Two kinds of weekly-plan tasks

Both hang off a `WeeklyPlan` and a `Cdp`, but pay differently:

- **Regular tasks** (`WeeklyPlanTask`, `/weekly-plan-tasks`): fixed `budget`/`hours` split among employees who clocked in on the biometric API. `closeTask` computes payments in one step (`CloseWeeklyPlanTaskAction`). Has `WeeklyPlanTaskInsumo` supplies and `WeeklyPlanTaskPartialClosure`.
- **Crop/harvest tasks** (`WeeklyPlanTaskCrop`, `/weekly-plan-tasks-crops`): payment is a **formula configured per `Crop`** driven by pounds (`lbs`) each employee harvested. Never touches the biometric API. Closing and calculating are **separate steps for separate roles**:
  - `status` 1 Pendiente → `startTask` → 2 En Progreso → `closeTask` (any authenticated user; stores employees' `lbs` + `CropInput` values, validates, no payments) → 3 Cerrada → `calculate/{id}` (`administrate_agricola`) → 4 Calculada. `cleanTask` resets to 1. `calculate` is idempotent (deletes previous `payments` rows for the task, regenerates) so it doubles as recalculation. Constants live on the model (`STATUS_*`, `STATUS_LABELS`, `isClosed()`).
  - The crop comes from the CDP (`plantation_controls.crop_id`); `WeeklyPlanTaskCrop::getCrop()` is a method, not a relation, on purpose. A CDP without a crop can't create/close a crop task (406).
  - **Calc engine** (`CalculateWeeklyPlanTaskCropPaymentsAction`): builds a `key → float` context from `crop_parameters` + the `crop_inputs` values captured at close + `employee_lbs` per employee, then runs `crop_steps` ordered by `step_order`. Each step: `operation` ∈ `addition|sustraction|divide|multiplication|look_up`, `left`/`right` are context keys or numeric literals, result stored under `result_key`. `look_up` finds the `crop_ranges` row with `key == left` and `min_value <= value <= max_value`, yields `result`. Steps must end with reserved keys `hours` and `amount` set, or it throws `NotAcceptable`. Context is rebuilt per employee. Payments land in `WeeklyPlanTaskEmployeePayment` with `task_crop_id` set (regular tasks set `task_plan_id`).
  - Crop config CRUD (`/crops`, `/crops-inputs`, `/crops-parameters`, `/crops-ranges`, `/crops-calculation-steps`) and `/weekly-plan-tasks-crop-inputs` are admin-only.

## Auth & authorization

JWT via `tymon/jwt-auth`, not Sanctum (Sanctum is installed but unused). Custom claims (`id`, `name`, `username`, `role`) are embedded in the token by `User::getJWTCustomClaims()`.

Two layers, both applied in route files:
- `jwt.auth` (package middleware) wraps essentially every route
- `admin` (`IsAdmin`) and `administrate_agricola` (`IsAdminagricola`) — aliased in `bootstrap/app.php`, they read `auth()->user()->role` and throw `UnauthorizedException`. Roles: `admin`, `adminagricola`.

There is also a per-user `UserPermission` model/table consumed by the frontend; it is **not** enforced by middleware. Some services additionally branch on `role` internally (e.g. `WeeklyPlanTaskService::getWeeklyPlanTasksByCdp`), so role checks are not only in middleware.

## Routes

`routes/api.php` is just `require_once` of `auth.php`, `users.php`, `permissions.php`, `agricola.php`, `reports.php`. All are under the `/api` prefix.

`agricola.php` has two blocks: `apiResource` CRUD at the top, then a "FUNCTIONALITYS" block of verb-style endpoints (`/weekly-plans/uploadTasks/{id}`, `/cdps/explodeTasks/{id}`, `/weekly-plan-tasks/closeTask/{id}`, `/weekly-plan-tasks-crops/calculate/{id}`). Note that CRUD-restricted-to-admin vs open-to-any-authenticated-user is decided by which nested `administrate_agricola` group a route sits in — read the group nesting before adding a route. Current split: master data (fincas, tasks, lotes, crops + crop config, recipes, cdps, finca-groups, task-guidelines, draft plans, annual-salaries) is admin; the weekly-plan operational resources (weekly-plans, weekly-plan-tasks, weekly-plan-tasks-crops, employees, supplies, partial closures) and `startTask`/`closeTask`/`getTasks*` are open to any JWT user; `calculate`, `cleanTask`, `getPayments`, uploads, explode, dashboard are admin. `GetFincaEmployees` (`/fincas/employees/{id}`) is deliberately outside the admin group.

## External integrations

`BIOMETRICO_URL` + `BIOMETRICO_APP_KEY` — an external biometric attendance API queried with `Http::withHeaders(['Authorization' => env(...)])`. Used by `EmployeesService` (roster per `finca.department_id`) and by regular-task closing (`CloseWeeklyPlanTaskAction`) to pull real clock-in entries for payment calculation. Crop tasks do not use it. Note `FLS` finca is special-cased to also pull `department_id=7`.

Excel via `maatwebsite/excel`: `app/Imports/Agricola/*` (bulk task/guideline/supply upload endpoints) and `app/Exports/Agricola/*` (the three `/reports/*` endpoints).

## Gotchas

- `bootstrap/providers.php` contains three entries with no matching class (`RecipeProvider`, `TaskGuidelinesProvider`, `TaskServiceInterface`). The app boots anyway; don't copy those names as a pattern.
- Models use PHP attributes (`#[Fillable([...])]`, `#[Hidden([...])]`) rather than `protected $fillable`.
- Config is read with `env()` directly inside services, so `php artisan config:cache` would break those reads.
- `WeeklyPlanTaskService::getWeeklyPlanTasksByCdp` and `WeeklyPlanTaskCropService` filter which tasks non-admin roles can see; mirror that when adding list endpoints.
- Migration `2026_09_07_000000_change_status_on_task_crop_weekly_plans_table` is a data migration (moves closed-with-payments crop tasks from status 3 → 4); don't reorder it.
