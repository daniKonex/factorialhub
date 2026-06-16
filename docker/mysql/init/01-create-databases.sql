-- Create test databases
CREATE DATABASE IF NOT EXISTS factorialhub_test_platform;
CREATE DATABASE IF NOT EXISTS factorialhub_tenant_demo;

-- Grant permissions
GRANT ALL PRIVILEGES ON factorialhub_test_platform.* TO 'root'@'%';
GRANT ALL PRIVILEGES ON factorialhub_tenant_demo.* TO 'root'@'%';
GRANT ALL PRIVILEGES ON `factorialhub_tenant_%`.* TO 'root'@'%';

FLUSH PRIVILEGES;
