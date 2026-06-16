# ADR-006: API-First Architecture

## Status
Accepted

## Context
FactorialHub must serve multiple clients (web dashboard, external integrations, mobile apps if needed) and eventually integrate with Factorial Marketplace. An API-first approach ensures consistency and reusability.

## Decision
We will implement an **API-First Architecture** with:

1. **RESTful API** as the primary interface
2. **Admin Dashboard** consuming the same API
3. **API Versioning** for backward compatibility
4. **Standardized Response Format** across all endpoints

### API Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                      API Layer                                │
├─────────────────────────────────────────────────────────────┤
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────────────┐  │
│  │   REST API  │  │  Webhooks   │  │  Admin Dashboard   │  │
│  │   (Public)  │  │  (Inbound)  │  │   (Internal)       │  │
│  └─────────────┘  └─────────────┘  └─────────────────────┘  │
└─────────────────────────────────────────────────────────────┘
                            │
              ┌─────────────┼─────────────┐
              ▼             ▼             ▼
    ┌─────────────────────────────────────────────────────┐
    │                 Application Layer                     │
    │  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐  │
    │  │  Tenancy    │  │   Sync      │  │  Provider   │  │
    │  │  Middleware │  │   Engine    │  │   Layer     │  │
    │  └─────────────┘  └─────────────┘  └─────────────┘  │
    └─────────────────────────────────────────────────────┘
```

### Response Format Standard

**Success Response:**
```json
{
  "success": true,
  "data": { ... },
  "message": "Optional message",
  "meta": {
    "tenant_id": "uuid",
    "timestamp": "2024-01-15T10:30:00Z",
    "request_id": "uuid",
    "pagination": {
      "current_page": 1,
      "per_page": 25,
      "total": 100,
      "total_pages": 4,
      "has_more": true
    }
  }
}
```

**Error Response:**
```json
{
  "success": false,
  "message": "Error description",
  "errors": {
    "field": ["error message"]
  },
  "meta": {
    "tenant_id": "uuid",
    "timestamp": "2024-01-15T10:30:00Z",
    "request_id": "uuid",
    "error_code": "ERROR_CODE"
  }
}
```

### API Versioning Strategy

- URL-based versioning: `/api/v1/resource`
- Current version: v1
- Deprecation headers for outdated versions
- Minimum 12-month support for deprecated versions

### Authentication

1. **API Keys**: For server-to-server integrations
2. **JWT Tokens**: For user sessions
3. **OAuth 2.0**: For Factorial Marketplace integration (Phase 2)
4. **Webhook Signatures**: For inbound webhooks

## Consequences

### Positive
- Consistent interface across all clients
- Simplified testing via API contracts
- Mobile-ready architecture
- Third-party integration ready

### Negative
- Initial development overhead
- Version maintenance burden
- Network latency for dashboard

## Implementation

1. **BaseApiController**: Standardized response handling
2. **ApiResource**: Transform models to API format
3. **ApiRequest**: Validation with tenant context
4. **TenantMiddleware**: Automatic tenant resolution

## References
- [ADR-001: Multi-Tenant Architecture](./001-multi-tenant-architecture.md)
- [ADR-002: Provider Abstraction Layer](./002-provider-abstraction.md)
