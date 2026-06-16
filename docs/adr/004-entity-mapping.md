# ADR-004: Entity Mapping Strategy

## Status
Accepted

## Context
FactorialHub must map entities between Factorial and external systems (Odoo, etc.). Each tenant may have custom field mappings and transformations. Mappings must be traceable and versioned.

## Decision
We will implement a **Dynamic Entity Mapping System** with persisted mapping configurations and runtime transformation.

### Mapping Architecture

1. **EntityMapping Model**: Stores mapping configurations
2. **FieldMapping**: Individual field mappings with transformers
3. **MappingEngine**: Executes transformations at runtime
4. **MappingValidator**: Validates mapping integrity

### Mapping Structure

```php
// entity_mappings table
{
    "id": 1,
    "tenant_id": "uuid",
    "source_type": "factorial_employee",
    "target_type": "odoo_hr_employee",
    "direction": "bidirectional",
    "field_mappings": [
        {
            "source_field": "first_name",
            "target_field": "name",
            "transformer": "concat",
            "transformer_options": {
                "fields": ["first_name", "last_name"],
                "separator": " "
            }
        },
        {
            "source_field": "email",
            "target_field": "work_email",
            "transformer": "direct",
            "transformer_options": null
        }
    ],
    "matching_key": "email",
    "version": 3,
    "created_at": "2024-01-15T10:00:00Z",
    "updated_at": "2024-01-20T15:30:00Z"
}
```

### Transformer Types

1. **direct**: 1:1 field mapping
2. **concat**: Combine multiple fields
3. **split**: Split field into multiple targets
4. **format**: Date/number formatting
5. **lookup**: Value lookup tables
6. **custom**: Tenant-specific logic via adapter

### Matching Keys

Every mapping defines a matching key for entity resolution:

- `email`: Email address matching
- `external_id`: System-specific ID
- `custom_field`: Tenant-defined matching field
- `composite`: Multiple field combination

## Consequences

### Positive
- Flexible mappings without code changes
- Tenant-specific customizations
- Versioned mapping history
- Runtime mapping updates

### Negative
- Database query overhead
- Complex validation required
- Potential for circular references

## Implementation Guidelines

1. Cache frequently accessed mappings
2. Validate mappings before sync execution
3. Log mapping version with each sync operation
4. Support mapping drafts and activation workflow

## References
- [ADR-002: Provider Abstraction Layer](./002-provider-abstraction.md)
- [ADR-003: Sync Engine Architecture](./003-sync-engine.md)
