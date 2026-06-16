# ADR-001: Multi-Tenant Architecture

## Status
Accepted

## Context
FactorialHub must support multiple customers (tenants) with complete data isolation while maintaining operational efficiency and cost-effectiveness.

## Decision
We will implement a **Database-per-Tenant** architecture with a shared **Platform Database** for tenant metadata, user authentication, and global configuration.

### Architecture Details

1. **Platform Database** (`factorialhub_platform`)
   - Tenant registry and metadata
   - User accounts and authentication
   - Global provider configurations
   - System-wide settings

2. **Tenant Databases** (`factorialhub_tenant_{id}`)
   - Entity mappings
   - Sync jobs and logs
   - Audit trails
   - Provider credentials (encrypted)
   - Tenant-specific settings

### Tenant Resolution Strategy

1. **Admin Dashboard**: Session-based tenant context
2. **API Requests**: `X-Tenant-ID` header or JWT claim
3. **Webhook Calls**: URL path-based tenant identification

## Consequences

### Positive
- Complete data isolation between tenants
- Independent scalability per tenant
- Simplified backup and restore operations
- Compliance with data residency requirements

### Negative
- Increased operational complexity
- Connection pooling challenges
- Migration coordination required

## Implementation Notes

- Use Laravel's database connection switching
- Implement `TenantContext` middleware
- Connection resolution via `TenantDatabaseResolver`
- Tenant ID validation on every request

## References
- [ADR-002: Provider Abstraction Layer](./002-provider-abstraction.md)
- [ADR-003: Sync Engine Architecture](./003-sync-engine.md)
