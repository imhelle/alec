# alec

ALEC (Animal Life Expectancy Comparisons) — a Yii2 (PHP 8.1) application for comparing
lifespan across mouse cohorts.

## Running locally (Docker)

```bash
docker compose up -d
```

This starts `nginx` (port 8090), `alec` (PHP-FPM), and `alec_mysql`. On startup the `alec`
container runs `composer install` and applies migrations automatically.

## Running tests

Tests are PHPUnit 10 unit tests located in `app/tests/unit/` and don't require a database
(repositories are mocked via `PHPUnit\Framework\MockObject`).

Inside the `alec` container:

```bash
docker exec -it alec-alec-1 bash
cd /var/www
composer install
./vendor/bin/phpunit
```

Or in a single command from the host:

```bash
docker exec alec-alec-1 php /var/www/vendor/bin/phpunit -c /var/www/phpunit.xml
```

Configuration — `app/phpunit.xml`, bootstrap — `app/tests/bootstrap.php` (just
`vendor/autoload.php`, no Yii2 initialization needed).

Coverage:
- `ChartServiceTest` — median calculation and survival-curve coordinate computation
  (`ChartService`)
- `CohortFilterTest` — type coercion in `CohortFilter::fromQueryParams()`, `allControls()`,
  `isUnfiltered()`
- `CohortServiceBuildLabelTest` — chart label building in `CohortService::buildLabel()` for
  branches that don't require DB access (repository mocked)

## Architecture

The project follows a layered architecture, moving business logic out of Yii2
ActiveRecord models into separate layers:

```
app/
├── domain/            # Interfaces and objects independent of Yii/DB
│   ├── services/          — ChartServiceInterface, CohortServiceInterface
│   ├── repositories/      — CohortRepositoryInterface
│   └── valueObjects/      — CohortFilter (readonly cohort-filter DTO)
├── infrastructure/    # Implementations of the domain interfaces
│   ├── services/          — ChartService, CohortService
│   ├── repositories/      — CohortRepository (DB queries via AR)
│   └── MetricsApi.php     — wrapper around the external metrics API
├── models/            # ActiveRecord models (Yii2 Gii) and related entities
│   ├── ar/                — generated base AR classes + Query
│   └── ...                — enriched models on top of ar/
├── controllers/       # Yii2 controllers (SiteController, ExperimentController, UploadController)
├── modules/           # contribute module (data-submission form)
├── migrations/        # DB migrations
├── console/           # Console commands (yii.php)
└── tests/unit/        # PHPUnit unit tests
```

Key principles:
- **DI via the Yii2 container** (`config/main.php`): interfaces from `domain/` are bound
  to implementations from `infrastructure/` (`ChartServiceInterface → ChartService`,
  `CohortServiceInterface → CohortService`, `CohortRepositoryInterface → CohortRepository`,
  `MetricsApiInterface → MetricsApi`).
- **`domain/`** must not depend on Yii2 or the database — plain PHP only (interfaces, DTOs
  such as `CohortFilter`).
- **`CohortFilter`** is the single place where cohort filter criteria are assembled (from
  request query parameters, `fromQueryParams()`); it's used both to build the DB query and
  to build the chart label (`CohortService::buildLabel()`), without being tied to any
  specific SQL.
- **`CohortRepository`** encapsulates all AR/DB access for cohorts — the service layer
  (`CohortService`) never talks to the database directly.

The project is under active refactoring (extracting anemic logic out of the `Cohort` AR,
domain entities/value objects, removing static calls to `Strain::getName()` /
`ActiveSubstance::getName()` from within the service) — see the commit history on the
`metrics` branch for the current task list.
