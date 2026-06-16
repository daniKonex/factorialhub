# FactorialHub Architecture

## Stack

- Laravel latest stable version
- PHP 8.3+
- MySQL
- Fly.io
- Metronic admin dashboard
- Laravel Queues
- Laravel Scheduler
- Redis optional for queues/cache
- PHPUnit / Pest for tests

## Deployment Model

Single Laravel application containing:

- Internal admin dashboard
- Public REST API
- Provider integration layer
- Sync engine
- Queue workers
- Scheduled commands

## High-Level Architecture

```text
Laravel App
├── app/Domain
│   ├── Tenancy
│   ├── Providers
│   ├── Sync
│   ├── Learning
│   ├── Audit
│   └── CircuitBreakers
├── app/Integrations
│   ├── Factorial
│   └── Odoo
├── app/CustomerAdapters
│   ├── DefaultAdapter
│   └── CustomerSpecificAdapters
├── app/Http
│   ├── Controllers/Admin
│   └── Controllers/Api
├── app/Jobs
├── app/Console/Commands
├── database/migrations
├── database/seeders
├── tests/Feature/Api
├── tests/Feature/Sync
├── tests/Unit
└── resources/views/admin
```

## Provider Pattern

Provider implementations must be reusable and tenant-aware.

Providers must receive credentials/configuration from the tenant provider configuration.

Provider code must not know about customer-specific rules.

### Provider interfaces

Create interfaces similar to:

```php
interface ProviderInterface
{
    public function testConnection(): ProviderConnectionResult;
}

interface EmployeeProviderInterface
{
    public function fetchEmployees(SyncContext $context): iterable;
    public function createEmployee(array $payload, SyncContext $context): ProviderMutationResult;
    public function updateEmployee(string $externalId, array $payload, SyncContext $context): ProviderMutationResult;
    public function disableEmployee(string $externalId, SyncContext $context): ProviderMutationResult;
}

interface ProjectProviderInterface
{
    public function fetchProjects(SyncContext $context): iterable;
    public function createProject(array $payload, SyncContext $context): ProviderMutationResult;
    public function updateProject(string $externalId, array $payload, SyncContext $context): ProviderMutationResult;
}

interface TimeTrackingProviderInterface
{
    public function fetchTimeEntries(SyncContext $context): iterable;
    public function createTimeEntry(array $payload, SyncContext $context): ProviderMutationResult;
    public function updateTimeEntry(string $externalId, array $payload, SyncContext $context): ProviderMutationResult;
}
```

## Customer Adapter Pattern

Customer-specific transformations must be isolated.

```php
interface CustomerAdapterInterface
{
    public function transformEmployee(array $employee, SyncContext $context): array;
    public function transformProject(array $project, SyncContext $context): array;
    public function transformTask(array $task, SyncContext $context): array;
    public function transformTimeEntry(array $timeEntry, SyncContext $context): array;
    public function validatePayload(string $entityType, array $payload, SyncContext $context): ValidationResult;
}
```

## Sync Flow

```text
Admin / Scheduler / API
→ Create sync_run
→ Source provider fetch
→ Normalize
→ Customer adapter transform
→ Validate
→ Circuit breaker pre-check
→ Destination provider upsert
→ Store mapping
→ Store audit logs
→ Circuit breaker post-check
→ Mark sync_run status
```

## Local Development

Local environment must be reproducible.

Required files:

- `.env.example`
- `docker-compose.yml`
- `Makefile` or composer scripts
- local MySQL service
- optional local Redis service
- documented setup commands

Expected commands:

```bash
cp .env.example .env
docker compose up -d
composer install
php artisan key:generate
php artisan migrate:fresh --seed
php artisan test
php artisan serve
```

## Backoffice

Backoffice path:

```text
/admin
```

Metronic reference project:

```text
/Users/danikonex/Code/KonexCommerce
```

Backoffice must provide:

- Login
- Tenants list
- Tenant detail
- Provider credentials management
- Connection test buttons
- Sync flow list
- Sync run detail
- Manual dry-run button
- Manual initial load button
- Retry failed records
- Pause/resume sync per tenant/entity
- Circuit breaker status
- Logs and audit views

## API First

All important operations must be available through internal APIs/services before being exposed in the UI.

The UI must call application services, not implement business logic.
