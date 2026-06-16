# Testing Strategy

## Testing Priority

The highest priority is API and integration flow coverage.

Backoffice visual/UI testing is lower priority for Phase 1.

## Required test layers

### Unit Tests

Cover:

- Payload transformation
- Mapping logic
- Hash calculation
- Circuit breaker logic
- Provider response normalization
- Learning KPI calculations

### Feature/API Tests

Cover every public API endpoint.

Required:

- Authentication
- Authorization
- Validation errors
- Successful responses
- Error responses
- Rate-limit behavior if implemented
- Tenant isolation

### Sync Flow Tests

These are critical.

Must cover:

- Employee initial load dry-run
- Employee initial load execute
- Employee incremental sync
- Employee update
- Employee disable
- Project sync Factorial → Odoo
- Task sync Factorial → Odoo
- Time tracking sync Factorial → Odoo
- Retry failed sync item
- Circuit breaker blocks risky run
- Idempotency: running same sync twice does not duplicate records
- Provider API failure handling
- Partial success handling

### Provider Contract Tests

External providers must be mocked using HTTP fakes.

Do not call real Factorial or Odoo APIs in CI.

Use fake responses stored in:

```text
tests/Fixtures/Factorial
tests/Fixtures/Odoo
```

### Learning API Tests

Required endpoints must be heavily tested.

Cover:

- Courses list
- Course detail
- Course statistics
- Employee progress
- Completion report
- Empty data
- Provider failure
- Cached response
- Recalculation

## Recommended commands

```bash
php artisan test
php artisan test --testsuite=Feature
php artisan test --testsuite=Unit
```

## Minimum CI Gate

A deployment to Fly.io must only happen if:

- Composer install succeeds
- Laravel Pint succeeds
- Static analysis succeeds if configured
- Migrations run successfully in test environment
- All tests pass

## Coverage expectation

Target:

- API + Sync services: high coverage
- Provider adapters: high coverage through mocks
- Backoffice UI: smoke tests only
