# Data Model

## tenants

Stores customer accounts.

Fields:

- id
- uuid
- name
- slug
- status: active, paused, disabled
- adapter_key
- created_at
- updated_at

## users

Laravel users for the internal backoffice.

Required seeded users:

- admin@konex.local
- operator@konex.local
- viewer@konex.local

Roles:

- admin
- operator
- viewer

## provider_connections

Stores tenant provider configuration.

Fields:

- id
- tenant_id
- provider_type: factorial, odoo
- name
- status: draft, active, paused, error
- base_url
- credentials_encrypted
- config_json
- last_connection_test_at
- last_connection_test_status
- created_at
- updated_at

## entity_mappings

Stores external entity identity mappings.

Fields:

- id
- tenant_id
- entity_type: employee, project, task, time_entry, learning_course
- source_provider
- destination_provider
- source_external_id
- destination_external_id
- matching_key
- matching_value
- source_hash
- destination_hash
- last_synced_at
- created_at
- updated_at

Unique index:

- tenant_id
- entity_type
- source_provider
- source_external_id
- destination_provider

## sync_flows

Defines reusable sync flows.

Fields:

- id
- tenant_id
- name
- entity_type
- source_provider
- destination_provider
- source_of_truth
- direction
- mode: manual, scheduled, webhook
- schedule_cron
- enabled
- config_json
- created_at
- updated_at

Examples:

- Employees Odoo to Factorial
- Projects Factorial to Odoo
- Tasks Factorial to Odoo
- Time Tracking Factorial to Odoo

## sync_runs

Stores each execution.

Fields:

- id
- uuid
- tenant_id
- sync_flow_id
- trigger_type: manual, scheduled, api, webhook
- mode: dry_run, execute
- status: queued, running, success, partial_success, failed, blocked
- started_at
- finished_at
- summary_json
- created_by_user_id
- created_at
- updated_at

## sync_run_items

Stores each record processed in a sync run.

Fields:

- id
- sync_run_id
- tenant_id
- entity_type
- source_external_id
- destination_external_id
- matching_key
- matching_value
- action: create, update, disable, skip, fail
- status: pending, success, failed, skipped, blocked
- before_payload_json
- after_payload_json
- error_message
- created_at
- updated_at

## provider_api_logs

Stores API request/response metadata.

Never store secrets or authorization headers.

Fields:

- id
- tenant_id
- provider_connection_id
- sync_run_id nullable
- direction: inbound, outbound
- method
- url
- request_headers_redacted_json
- request_payload_redacted_json
- response_status
- response_payload_redacted_json
- duration_ms
- error_message
- created_at

## circuit_breaker_rules

Fields:

- id
- tenant_id
- sync_flow_id nullable
- entity_type
- rule_key
- enabled
- threshold_json
- created_at
- updated_at

Examples:

- max_error_rate
- max_records_changed
- max_records_disabled
- max_consecutive_failures
- critical_field_change_requires_approval

## circuit_breaker_events

Fields:

- id
- tenant_id
- sync_run_id
- rule_key
- status: triggered, acknowledged, resolved
- message
- payload_json
- created_at
- updated_at

## learning_cache

Stores calculated learning API data.

Fields:

- id
- tenant_id
- cache_key
- metric_type
- payload_json
- calculated_at
- expires_at
- created_at
- updated_at
