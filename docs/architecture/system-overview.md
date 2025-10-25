# TravianZ1 System Architecture Overview

## System Architecture

### High-Level Architecture
```
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│   Load Balancer │    │   Web Server    │    │    Database     │
│    (Nginx)      │◄──►│   (Apache +     │◄──►│   (MariaDB)     │
│                 │    │    PHP 8.3)     │    │                 │
└─────────────────┘    └─────────────────┘    └─────────────────┘
         │                       │                       │
         ▼                       ▼                       ▼
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│      CDN        │    │   File Storage  │    │   Cache Layer   │
│   (Static       │    │   (Uploads/     │    │    (Redis)      │
│    Assets)      │    │    Backups)     │    │                 │
└─────────────────┘    └─────────────────┘    └─────────────────┘
```

### Component Overview

#### Web Application Layer
- **Framework**: Custom PHP 8.3 application
- **Web Server**: Apache 2.4 with mod_rewrite
- **Session Management**: Secure PHP sessions with database storage
- **Authentication**: Custom authentication system with CSRF protection

#### Database Layer
- **Primary Database**: MariaDB 11.x
- **Connection**: PDO with prepared statements
- **Backup Strategy**: Automated daily backups with point-in-time recovery
- **Performance**: Query optimization and indexing

#### Security Layer
- **Input Validation**: Centralized validation framework
- **Output Encoding**: Context-aware output encoding
- **CSRF Protection**: Token-based CSRF protection
- **SQL Injection Prevention**: Parameterized queries only
- **XSS Prevention**: Content Security Policy (CSP)

#### Caching Strategy
- **Application Cache**: File-based caching for templates
- **Database Cache**: Query result caching
- **Static Assets**: Browser caching with versioning
- **Session Cache**: Optimized session storage

## Directory Structure

### Application Structure
```
TravianZ1/
├── Admin/                  # Administrative interface
├── GameEngine/            # Core game logic
│   ├── Database.php       # Database abstraction layer
│   ├── Session.php        # Session management
│   ├── Village.php        # Village management
│   └── Military.php       # Military system
├── Templates/             # UI templates
├── Security/              # Security utilities
├── config/               # Configuration files
├── storage/              # Runtime storage
├── logs/                 # Application logs
├── scripts/              # Maintenance scripts
└── tests/                # Test suites
```

### Configuration Management
- **Environment Variables**: `.env` file for environment-specific settings
- **Application Config**: `config/` directory for application settings
- **Database Config**: Centralized database configuration
- **Security Config**: Security policy configuration

## Data Flow

### User Request Flow
1. **Request Reception**: Load balancer receives user request
2. **Routing**: Apache routes request to appropriate PHP handler
3. **Authentication**: Session validation and user authentication
4. **Authorization**: Permission checking for requested resource
5. **Business Logic**: Core game logic processing
6. **Database Operations**: Data retrieval/modification
7. **Response Generation**: Template rendering and response creation
8. **Response Delivery**: Optimized response delivery to client

### Game Logic Flow
1. **Resource Management**: Automatic resource production calculation
2. **Building System**: Construction queue processing
3. **Military Operations**: Troop movement and combat resolution
4. **Market System**: Trade offer processing
5. **Alliance System**: Alliance management and communication
6. **Reporting System**: Battle and activity report generation

## Security Architecture

### Defense in Depth
1. **Network Security**: Firewall and DDoS protection
2. **Application Security**: Input validation and output encoding
3. **Database Security**: Parameterized queries and least privilege
4. **Session Security**: Secure session management
5. **File Security**: Restricted file upload and execution

### Security Controls
- **Authentication**: Multi-factor authentication support
- **Authorization**: Role-based access control (RBAC)
- **Audit Logging**: Comprehensive security event logging
- **Encryption**: Data encryption at rest and in transit
- **Monitoring**: Real-time security monitoring and alerting

## Performance Considerations

### Optimization Strategies
- **Database Optimization**: Query optimization and indexing
- **Caching**: Multi-level caching strategy
- **Static Assets**: CDN and browser caching
- **Code Optimization**: PHP OPcache and code profiling
- **Resource Management**: Efficient memory and CPU usage

### Scalability Design
- **Horizontal Scaling**: Load balancer support for multiple web servers
- **Database Scaling**: Read replicas and connection pooling
- **Session Scaling**: Shared session storage
- **File Storage**: Distributed file storage support
- **Monitoring**: Performance monitoring and alerting

## Deployment Architecture

### Environment Separation
- **Development**: Local Docker environment
- **Staging**: Production-like testing environment
- **Production**: High-availability production environment

### Container Architecture
```yaml
services:
  web:          # PHP 8.3 + Apache
  db:           # MariaDB 11
  cache:        # Redis (optional)
  monitoring:   # Application monitoring
```

### CI/CD Pipeline
1. **Source Control**: Git-based version control
2. **Automated Testing**: Unit, integration, and E2E tests
3. **Security Scanning**: Automated vulnerability scanning
4. **Build Process**: Docker image building
5. **Deployment**: Automated deployment with rollback capability

---

**Document Version**: 1.0  
**Last Updated**: October 25, 2025  
**Next Review**: November 25, 2025
