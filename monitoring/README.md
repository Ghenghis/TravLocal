# Monitoring Directory

## Overview
This directory contains monitoring and observability configuration for TravianZ1.

## Components

### Metrics Collection (`metrics/`)
- **Application metrics** - Performance and usage metrics
- **System metrics** - Server resource utilization
- **Business metrics** - Game-specific KPIs
- **Custom dashboards** - Grafana dashboard configurations

### Alerting (`alerts/`)
- **Alert rules** - Prometheus alerting rules
- **Notification channels** - Slack, email, webhook configurations
- **Escalation policies** - Alert escalation procedures
- **Runbooks** - Response procedures for common alerts

## Monitoring Stack

### Recommended Tools
- **Prometheus** - Metrics collection and storage
- **Grafana** - Visualization and dashboards
- **AlertManager** - Alert routing and notification
- **Loki** - Log aggregation (optional)

### Key Metrics to Monitor
- **Application Performance**
  - Response time (p50, p95, p99)
  - Request rate and error rate
  - Database query performance
  - Memory and CPU usage

- **Business Metrics**
  - Active users and sessions
  - Game actions per minute
  - Revenue metrics (if applicable)
  - User engagement metrics

- **Infrastructure Metrics**
  - Server resource utilization
  - Database performance
  - Network latency
  - Disk usage and I/O

### Alert Categories
- **Critical** - Service down, data loss risk
- **Warning** - Performance degradation, capacity issues
- **Info** - Deployment notifications, maintenance windows

## Configuration

### Environment Setup
```bash
# Monitoring endpoints
PROMETHEUS_URL=http://localhost:9090
GRAFANA_URL=http://localhost:3000
ALERTMANAGER_URL=http://localhost:9093

# Alert notification
SLACK_WEBHOOK_URL=https://hooks.slack.com/...
EMAIL_ALERTS=admin@travianz.com
```

### Health Checks
- **Application health** - `/health` endpoint
- **Database connectivity** - Connection pool status
- **External dependencies** - Third-party service status
- **Resource availability** - Disk space, memory

---

**Last Updated**: October 25, 2025
