# FactorialHub Integration Onboarding Guide

This guide walks through connecting Factorial HR with external systems using FactorialHub.

## Prerequisites

- Access to FactorialHub admin dashboard
- Valid API credentials for Factorial
- Valid API credentials for your ERP system (e.g., Odoo)
- Tenant configured in FactorialHub

## Step-by-Step Onboarding

### 1. Configure Factorial Provider

First, set up the connection to Factorial HR:

```bash
# Get your Factorial API key from Factorial settings
curl -X POST https://api.factorialhr.com/v1/keys \
  -H "Authorization: Bearer YOUR_TOKEN"

# Configure Factorial provider in FactorialHub
curl -X POST https://your-factorialhub.com/api/providers \
  -H "X-Tenant-ID: your-tenant-id" \
  -H "Authorization: Bearer YOUR_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "provider_type": "factorial",
    "provider_name": "Production Factorial",
    "credentials": {
      "api_key": "YOUR_FACTORIAL_API_KEY",
      "base_url": "https://api.factorialhr.com"
    },
    "settings": {
      "timeout": 30,
      "retry_attempts": 3
    }
  }'
```

### 2. Test Factorial Connection

```bash
curl -X POST https://your-factorialhub.com/api/providers/{provider_id}/test \
  -H "X-Tenant-ID: your-tenant-id" \
  -H "Authorization: Bearer YOUR_API_KEY"
```

Expected response:
```json
{
  "success": true,
  "data": {
    "success": true,
    "message": "Connected to Factorial API",
    "metadata": {"base_url": "https://api.factorialhr.com"}
  }
}
```

### 3. Configure External System (Odoo Example)

```bash
# Configure Odoo provider
curl -X POST https://your-factorialhub.com/api/providers \
  -H "X-Tenant-ID: your-tenant-id" \
  -H "Authorization: Bearer YOUR_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "provider_type": "odoo",
    "provider_name": "Production Odoo",
    "credentials": {
      "url": "https://your-odoo-instance.com",
      "database": "your_database_name",
      "username": "api_user",
      "password": "API_USER_PASSWORD",
      "api_key": "OPTIONAL_API_KEY_FOR_ODOO_17+"
    },
    "settings": {
      "timeout": 60,
      "use_json_rpc": true
    }
  }'
```

### 4. Test Odoo Connection

```bash
curl -X POST https://your-factorialhub.com/api/providers/{provider_id}/test \
  -H "X-Tenant-ID: your-tenant-id" \
  -H "Authorization: Bearer YOUR_API_KEY"
```

### 5. Create Entity Mapping

Define how Factorial employees map to Odoo employees:

```bash
curl -X POST https://your-factorialhub.com/api/mappings \
  -H "X-Tenant-ID: your-tenant-id" \
  -H "Authorization: Bearer YOUR_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "source_type": "factorial_employee",
    "target_type": "odoo_hr_employee",
    "direction": "bidirectional",
    "field_mappings": [
      {
        "source_field": "full_name",
        "target_field": "name",
        "transformer": "direct"
      },
      {
        "source_field": "email",
        "target_field": "work_email",
        "transformer": "direct"
      },
      {
        "source_field": "birthday",
        "target_field": "birthday",
        "transformer": "format",
        "transformer_options": {
          "format": "Y-m-d"
        }
      }
    ],
    "matching_key": "email",
    "matching_options": {
      "case_sensitive": false,
      "trim_whitespace": true
    }
  }'
```

### 6. Preview Mapping (Dry-Run)

Before activating the mapping, preview how data will transform:

```bash
curl -X POST https://your-factorialhub.com/api/mappings/{mapping_id}/preview \
  -H "X-Tenant-ID: your-tenant-id" \
  -H "Authorization: Bearer YOUR_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "sample_data": {
      "full_name": "John Doe",
      "email": "john.doe@company.com",
      "birthday": "1990-05-15"
    },
    "direction": "push"
  }'
```

### 7. Activate Mapping

```bash
curl -X POST https://your-factorialhub.com/api/mappings/{mapping_id}/activate \
  -H "X-Tenant-ID: your-tenant-id" \
  -H "Authorization: Bearer YOUR_API_KEY"
```

### 8. Run Initial Load (With Safety)

**IMPORTANT**: Always use the initial load workflow for first-time syncs.
This runs a dry-run first and requires manual approval before making changes.

```bash
# Step 8a: Trigger initial load (creates preview)
curl -X POST https://your-factorialhub.com/api/sync/trigger \
  -H "X-Tenant-ID: your-tenant-id" \
  -H "Authorization: Bearer YOUR_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "job_type": "employee_sync",
    "source_provider": "factorial",
    "target_provider": "odoo",
    "direction": "push",
    "mapping_id": "your-mapping-id",
    "initial_load": true
  }'
```

Response:
```json
{
  "success": true,
  "status": "preview_completed",
  "dry_run_result": {
    "total": 150,
    "created": 142,
    "updated": 8,
    "failed": 0
  },
  "awaiting_approval": true,
  "approval_url": "/api/sync/jobs/{job_id}/approve-initial-load",
  "message": "Dry-run preview completed. Review results and approve to execute real sync."
}
```

**Review the preview carefully before approving!**

### 9. Approve and Execute Real Initial Load

```bash
# Step 9: Approve after reviewing preview
curl -X POST https://your-factorialhub.com/api/sync/jobs/{job_id}/approve-initial-load \
  -H "X-Tenant-ID: your-tenant-id" \
  -H "Authorization: Bearer YOUR_API_KEY"
```

### 10. Monitor Sync Progress

```bash
# Get job status
curl https://your-factorialhub.com/api/sync/jobs/{job_id} \
  -H "X-Tenant-ID: your-tenant-id" \
  -H "Authorization: Bearer YOUR_API_KEY"

# Get detailed logs
curl https://your-factorialhub.com/api/sync/jobs/{job_id}/logs \
  -H "X-Tenant-ID: your-tenant-id" \
  -H "Authorization: Bearer YOUR_API_KEY"
```

### 11. Set Up Recurring Sync (Optional)

Configure automatic daily sync after successful initial load:

```bash
# Schedule via cron or your orchestration tool
curl -X POST https://your-factorialhub.com/api/sync/trigger \
  -H "X-Tenant-ID: your-tenant-id" \
  -H "Authorization: Bearer YOUR_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "job_type": "employee_sync",
    "source_provider": "factorial",
    "target_provider": "odoo",
    "direction": "push",
    "mapping_id": "your-mapping-id",
    "dry_run": false
  }'
```

## Troubleshooting

### Connection Errors

1. Verify API credentials are correct
2. Check provider status: `GET /api/providers/{id}`
3. Test connection: `POST /api/providers/{id}/test`
4. Check audit logs: `GET /api/audit/logs?event_type=sync_completed`

### Mapping Errors

1. Preview mapping before activation
2. Check field names match provider schemas
3. Verify transformer options are valid
4. Review sync logs: `GET /api/sync/jobs/{id}/logs`

### Rate Limiting

Factorial API has rate limits. Configure sync jobs with appropriate batch sizes:

```json
{
  "settings": {
    "batch_size": 100,
    "rate_limit_delay": 1
  }
}
```

## Security Best Practices

1. **Never commit real credentials** to version control
2. **Use encrypted credential storage** (automatic in FactorialHub)
3. **Rotate API keys regularly**
4. **Use read-only API users** where possible
5. **Enable audit logging** for all operations
6. **Review initial load previews** before approving

## Support

- API Reference: `/docs/api-reference.md`
- Architecture: `/docs/architecture/system-overview.md`
- ADRs: `/docs/adr/`
