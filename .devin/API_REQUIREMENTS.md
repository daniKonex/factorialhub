# API Requirements

## API Principles

- API-first
- JSON only
- Versioned under `/api/v1`
- Authenticated
- Tenant-aware
- Strong validation
- Consistent error format

## Internal Admin APIs

Required endpoints:

```text
GET /api/v1/tenants
POST /api/v1/tenants
GET /api/v1/tenants/{tenant}

GET /api/v1/tenants/{tenant}/providers
POST /api/v1/tenants/{tenant}/providers
POST /api/v1/tenants/{tenant}/providers/{provider}/test-connection

GET /api/v1/tenants/{tenant}/sync-flows
POST /api/v1/tenants/{tenant}/sync-flows/{syncFlow}/dry-run
POST /api/v1/tenants/{tenant}/sync-flows/{syncFlow}/run
POST /api/v1/tenants/{tenant}/sync-runs/{syncRun}/retry-failed

GET /api/v1/tenants/{tenant}/sync-runs
GET /api/v1/tenants/{tenant}/sync-runs/{syncRun}
```

## Learning API

Public API for customer consumption.

Initial endpoints:

```text
GET /api/v1/learning/courses
GET /api/v1/learning/courses/{courseId}
GET /api/v1/learning/courses/{courseId}/statistics
GET /api/v1/learning/employees/{employeeId}/progress
GET /api/v1/learning/employees/{employeeId}/courses
GET /api/v1/learning/reports/completion
```

## Standard Error Response

```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "The request is invalid.",
    "details": {}
  }
}
```

## Test Requirements

Every API endpoint must have tests for:

- success
- validation failure
- unauthorized
- forbidden
- tenant isolation
- provider failure when relevant
