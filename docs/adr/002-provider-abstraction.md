# ADR-002: Provider Abstraction Layer

## Status
Accepted

## Context
FactorialHub must integrate with multiple external systems (Factorial, Odoo, and future providers like Business Central, SAP, Sage, NetSuite). Each provider has unique APIs, authentication mechanisms, and data models.

## Decision
We will implement a **Provider Abstraction Layer** using the **Adapter Pattern** combined with a **Plugin Architecture**.

### Architecture Components

1. **Core Contracts** (reusable)
   - `ProviderInterface`: Base contract for all providers
   - `SyncableInterface`: Contract for sync operations
   - `EntityMapperInterface`: Contract for entity mapping
   - `AuthenticationInterface`: Contract for authentication

2. **Provider Implementations** (reusable)
   - `FactorialProvider`: Factorial API integration
   - `OdooProvider`: Odoo XML-RPC/JSON-RPC integration

3. **Tenant Adapters** (customer-specific)
   - `TenantFactorialAdapter`: Customer-specific Factorial logic
   - `TenantOdooAdapter`: Customer-specific Odoo logic

### Class Hierarchy

```
ProviderInterface
├── FactorialProvider (core implementation)
│   └── TenantFactorialAdapter (customer-specific)
├── OdooProvider (core implementation)
│   └── TenantOdooAdapter (customer-specific)
└── FutureProvider
    └── TenantFutureAdapter
```

## Decision Rationale

1. **Reusability**: Core provider logic is shared across all tenants
2. **Customization**: Tenant adapters allow customer-specific logic
3. **Extensibility**: New providers require only core implementation
4. **Maintainability**: Core provider changes propagate automatically

## Consequences

### Positive
- Code reuse across tenants
- Clear separation of concerns
- Simplified testing
- Future provider onboarding is streamlined

### Negative
- Additional abstraction layer complexity
- Potential performance overhead
- Requires discipline to avoid logic leakage

## Implementation Guidelines

1. **Never** put tenant-specific logic in core providers
2. **Always** use adapters for custom transformations
3. **Prefer** composition over inheritance in adapters
4. **Document** all adapter hooks and extension points

## References
- [ADR-001: Multi-Tenant Architecture](./001-multi-tenant-architecture.md)
- [ADR-004: Entity Mapping Strategy](./004-entity-mapping.md)
