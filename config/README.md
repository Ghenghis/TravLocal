# Configuration Directory

## Overview
This directory contains configuration files for the TravianZ1 application.

## Configuration Files

### Environment Configuration
- **`.env`** - Environment-specific variables (not in version control)
- **`.env.example`** - Template for environment variables
- **`.env.production`** - Production environment template
- **`.env.staging`** - Staging environment template

### Application Configuration
- **`app.php`** - Main application configuration
- **`database.php`** - Database connection settings
- **`security.php`** - Security policy configuration
- **`cache.php`** - Caching configuration
- **`logging.php`** - Logging configuration

### Service Configuration
- **`docker/`** - Docker-specific configuration
- **`nginx/`** - Nginx configuration files
- **`apache/`** - Apache configuration files

## Configuration Management

### Environment Variables
All sensitive configuration should use environment variables:
```bash
DB_HOST=localhost
DB_PORT=3306
DB_NAME=travianz
DB_USER=travian
DB_PASS=secure_password
```

### Security Best Practices
- Never commit sensitive data to version control
- Use strong, unique passwords
- Rotate secrets regularly
- Implement least privilege access
- Enable audit logging

### Configuration Validation
- Validate all configuration on application startup
- Provide meaningful error messages for invalid config
- Include default values where appropriate
- Document all configuration options

---

**Last Updated**: October 25, 2025
