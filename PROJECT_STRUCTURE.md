# TravianZ1 Project Structure

## Overview
This document describes the complete directory structure and organization of the TravianZ1 enterprise-grade browser game platform.

## Directory Structure

```
TravianZ1_2025/
├── 📁 .github/                     # GitHub configuration
│   ├── workflows/                  # CI/CD workflows
│   ├── ISSUE_TEMPLATE/            # Issue templates
│   ├── PULL_REQUEST_TEMPLATE.md   # PR template
│   └── dependabot.yml             # Dependency updates
│
├── 📁 Admin/                       # Administrative interface
│   ├── Include/                    # Admin includes
│   ├── Mods/                      # Admin modifications
│   └── *.php                      # Admin pages
│
├── 📁 GameEngine/                  # Core game logic
│   ├── Database.php               # Database abstraction
│   ├── Session.php                # Session management
│   ├── Village.php                # Village management
│   ├── Military.php               # Military system
│   └── *.php                      # Other game components
│
├── 📁 Templates/                   # UI templates
│   ├── *.tpl                      # Template files
│   └── lang/                      # Language files
│
├── 📁 Security/                    # Security utilities
│   ├── validation.php             # Input validation
│   ├── csrf.php                   # CSRF protection
│   └── sanitization.php           # Data sanitization
│
├── 📁 config/                      # Configuration files
│   ├── .gitkeep                   # Directory placeholder
│   ├── app.php                    # Application config
│   ├── database.php               # Database config
│   └── security.php               # Security config
│
├── 📁 docs/                        # Documentation
│   ├── api/                       # API documentation
│   ├── architecture/              # System architecture
│   ├── database/                  # Database documentation
│   ├── deployment/                # Deployment guides
│   ├── operations/                # Operational procedures
│   ├── security/                  # Security documentation
│   └── user-guides/               # User documentation
│
├── 📁 docker/                      # Docker configuration
│   ├── Dockerfile                 # Main application container
│   ├── docker-compose.yml         # Service orchestration
│   └── initdb/                    # Database initialization
│
├── 📁 logs/                        # Application logs
│   ├── .gitkeep                   # Directory placeholder
│   ├── application.log            # General application logs
│   ├── error.log                  # Error logs
│   ├── security.log               # Security events
│   └── performance.log            # Performance metrics
│
├── 📁 monitoring/                  # Monitoring configuration
│   ├── metrics/                   # Metrics collection
│   ├── alerts/                    # Alert configuration
│   └── dashboards/                # Monitoring dashboards
│
├── 📁 scripts/                     # Automation scripts
│   ├── backup/                    # Backup scripts
│   ├── deployment/                # Deployment automation
│   ├── maintenance/               # Maintenance scripts
│   ├── migration/                 # Database migrations
│   └── testing/                   # Test automation
│
├── 📁 storage/                     # Runtime storage
│   ├── cache/                     # Application cache
│   ├── sessions/                  # PHP sessions
│   ├── uploads/                   # User uploads
│   └── backups/                   # Backup files
│
├── 📁 tests/                       # Test suites
│   ├── Unit/                      # Unit tests
│   ├── Integration/               # Integration tests
│   ├── Feature/                   # Feature tests
│   └── _helpers/                  # Test helpers
│
├── 📁 tools/                       # Development tools
│   ├── psr4_namespace_helper.php  # PSR-4 migration tool
│   └── code_analyzer.php          # Code analysis tool
│
├── 📁 var/                         # Variable data
│   ├── log/                       # Legacy logs
│   └── cache/                     # Legacy cache
│
├── 📄 .env.example                 # Environment template
├── 📄 .gitignore                   # Git ignore rules
├── 📄 .htaccess                    # Apache configuration
├── 📄 composer.json                # PHP dependencies
├── 📄 docker-compose.yml           # Docker services
├── 📄 Makefile                     # Build automation
├── 📄 phpcs.xml                    # Code style rules
├── 📄 phpstan.neon                 # Static analysis config
├── 📄 phpunit.xml.dist             # Test configuration
├── 📄 README.md                    # Project overview
├── 📄 ENTERPRISE_BLUEPRINT.md      # Enterprise architecture
├── 📄 ENTERPRISE_ACTION_PLAN_2025.md # Migration plan
├── 📄 TODO_INTERACTIVE_2025.md     # Interactive todo list
└── 📄 *.php                        # Application entry points
```

## Directory Purposes

### 🏗️ Core Application
- **`Admin/`** - Administrative interface for game management
- **`GameEngine/`** - Core game logic and business rules
- **`Templates/`** - User interface templates and themes
- **`Security/`** - Security utilities and protection mechanisms

### ⚙️ Configuration & Environment
- **`config/`** - Application configuration files
- **`.env.example`** - Environment variable template
- **`docker/`** - Container configuration and orchestration

### 📚 Documentation
- **`docs/`** - Comprehensive project documentation
- **`README.md`** - Project overview and quick start
- **`ENTERPRISE_BLUEPRINT.md`** - Enterprise architecture guide

### 🔧 Development & Operations
- **`scripts/`** - Automation scripts for various operations
- **`tools/`** - Development and migration utilities
- **`monitoring/`** - System monitoring and observability

### 🧪 Testing & Quality
- **`tests/`** - Automated test suites
- **`phpcs.xml`** - Code style configuration
- **`phpstan.neon`** - Static analysis configuration
- **`phpunit.xml.dist`** - Test framework configuration

### 💾 Runtime & Storage
- **`storage/`** - Runtime application data
- **`logs/`** - Application and system logs
- **`var/`** - Legacy variable data (being phased out)

## File Naming Conventions

### PHP Files
- **Classes**: `PascalCase.php` (e.g., `DatabaseManager.php`)
- **Functions**: `snake_case.php` (e.g., `user_functions.php`)
- **Pages**: `lowercase.php` (e.g., `login.php`, `village.php`)

### Documentation
- **Markdown**: `kebab-case.md` (e.g., `installation-guide.md`)
- **README files**: `README.md` in each directory
- **Configuration**: `lowercase.extension` (e.g., `phpcs.xml`)

### Scripts
- **Shell scripts**: `kebab-case.sh` (e.g., `deploy-production.sh`)
- **PHP scripts**: `snake_case.php` (e.g., `migrate_database.php`)
- **Batch files**: `kebab-case.bat` (e.g., `setup-environment.bat`)

### Templates
- **Template files**: `lowercase.tpl` (e.g., `header.tpl`)
- **Language files**: `language.css` (e.g., `en.css`)
- **Stylesheets**: `kebab-case.css` (e.g., `game-interface.css`)

## Access Permissions

### Directory Permissions
```bash
# Application directories (read-only for web server)
chmod 755 Admin/ GameEngine/ Templates/ Security/

# Configuration directories (restricted access)
chmod 750 config/ scripts/

# Storage directories (read-write for web server)
chmod 775 storage/ logs/ var/

# Executable scripts
chmod +x scripts/**/*.sh
```

### File Permissions
```bash
# PHP files (readable by web server)
chmod 644 *.php

# Configuration files (restricted access)
chmod 640 config/*.php .env

# Log files (writable by web server)
chmod 664 logs/*.log

# Executable scripts
chmod 755 scripts/**/*.sh
```

## Security Considerations

### Sensitive Directories
- **`config/`** - Contains sensitive configuration
- **`logs/`** - May contain sensitive information
- **`storage/`** - Contains user data and sessions
- **`.env`** - Environment variables (never commit)

### Web Server Access
- **Public**: Root directory, `Templates/`, `css/`, `img/`, `gpack/`
- **Protected**: `Admin/`, `GameEngine/`, `Security/`, `config/`
- **Restricted**: `logs/`, `storage/`, `scripts/`, `tests/`

### File Upload Security
- **Allowed locations**: `storage/uploads/`
- **File type restrictions**: Images only (jpg, png, gif)
- **Size limits**: Configurable per file type
- **Virus scanning**: Recommended for production

## Maintenance

### Regular Cleanup
- **Log rotation**: Automated daily rotation
- **Cache cleanup**: Automated cache expiration
- **Backup cleanup**: Retain backups per policy
- **Session cleanup**: Automated session garbage collection

### Monitoring
- **Disk usage**: Monitor storage directories
- **Log growth**: Monitor log file sizes
- **Performance**: Monitor application response times
- **Security**: Monitor access patterns and errors

---

**Document Version**: 1.0  
**Last Updated**: October 25, 2025  
**Maintainer**: TravianZ1 Development Team
