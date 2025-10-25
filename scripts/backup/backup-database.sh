#!/bin/bash

# TravianZ1 Database Backup Script
# Version: 1.0
# Author: TravianZ1 DevOps Team

set -euo pipefail

# Configuration
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "$SCRIPT_DIR/../.." && pwd)"
BACKUP_DIR="$PROJECT_ROOT/storage/backups"
LOG_FILE="$PROJECT_ROOT/logs/backup-$(date +%Y%m%d-%H%M%S).log"

# Default retention (days)
RETENTION_DAYS=${BACKUP_RETENTION_DAYS:-30}

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m'

# Logging functions
log() {
    echo -e "${BLUE}[$(date +'%Y-%m-%d %H:%M:%S')]${NC} $1" | tee -a "$LOG_FILE"
}

error() {
    echo -e "${RED}[ERROR]${NC} $1" | tee -a "$LOG_FILE"
    exit 1
}

success() {
    echo -e "${GREEN}[SUCCESS]${NC} $1" | tee -a "$LOG_FILE"
}

warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1" | tee -a "$LOG_FILE"
}

# Load environment variables
load_env() {
    if [[ -f "$PROJECT_ROOT/.env" ]]; then
        set -a
        source "$PROJECT_ROOT/.env"
        set +a
        log "Environment variables loaded"
    else
        error ".env file not found"
    fi
}

# Check prerequisites
check_prerequisites() {
    log "Checking prerequisites..."
    
    # Check if Docker is running
    if ! docker info >/dev/null 2>&1; then
        error "Docker is not running"
    fi
    
    # Check if database container is running
    if ! docker-compose -f "$PROJECT_ROOT/docker-compose.yml" ps db | grep -q "Up"; then
        error "Database container is not running"
    fi
    
    # Create backup directory
    mkdir -p "$BACKUP_DIR"
    mkdir -p "$(dirname "$LOG_FILE")"
    
    success "Prerequisites check passed"
}

# Create database backup
backup_database() {
    local timestamp=$(date +%Y%m%d_%H%M%S)
    local backup_file="$BACKUP_DIR/database_backup_$timestamp.sql"
    local compressed_file="$backup_file.gz"
    
    log "Starting database backup..."
    log "Backup file: $backup_file"
    
    # Create database dump
    if docker-compose -f "$PROJECT_ROOT/docker-compose.yml" exec -T db \
        mysqldump \
        --single-transaction \
        --routines \
        --triggers \
        --events \
        --add-drop-database \
        --databases \
        -u root \
        -p"${DB_ROOT_PASS}" \
        "${DB_NAME}" > "$backup_file"; then
        
        success "Database dump created successfully"
    else
        error "Failed to create database dump"
    fi
    
    # Compress backup
    log "Compressing backup..."
    if gzip "$backup_file"; then
        success "Backup compressed: $compressed_file"
        echo "$compressed_file" > "$BACKUP_DIR/latest_backup.txt"
    else
        error "Failed to compress backup"
    fi
    
    # Verify backup integrity
    verify_backup "$compressed_file"
}

# Verify backup integrity
verify_backup() {
    local backup_file="$1"
    
    log "Verifying backup integrity..."
    
    # Check if file exists and is not empty
    if [[ ! -f "$backup_file" ]] || [[ ! -s "$backup_file" ]]; then
        error "Backup file is missing or empty"
    fi
    
    # Test gzip integrity
    if ! gzip -t "$backup_file" >/dev/null 2>&1; then
        error "Backup file is corrupted"
    fi
    
    # Check SQL content
    if ! zcat "$backup_file" | head -20 | grep -q "MySQL dump"; then
        error "Backup file does not contain valid MySQL dump"
    fi
    
    success "Backup integrity verified"
}

# Cleanup old backups
cleanup_old_backups() {
    log "Cleaning up old backups (retention: $RETENTION_DAYS days)..."
    
    local deleted_count=0
    
    # Find and delete old backup files
    while IFS= read -r -d '' file; do
        rm "$file"
        ((deleted_count++))
        log "Deleted old backup: $(basename "$file")"
    done < <(find "$BACKUP_DIR" -name "database_backup_*.sql.gz" -type f -mtime +$RETENTION_DAYS -print0 2>/dev/null)
    
    if [[ $deleted_count -gt 0 ]]; then
        success "Cleaned up $deleted_count old backup(s)"
    else
        log "No old backups to clean up"
    fi
}

# Generate backup report
generate_report() {
    local backup_count=$(find "$BACKUP_DIR" -name "database_backup_*.sql.gz" -type f | wc -l)
    local total_size=$(du -sh "$BACKUP_DIR" 2>/dev/null | cut -f1 || echo "Unknown")
    local latest_backup=$(cat "$BACKUP_DIR/latest_backup.txt" 2>/dev/null || echo "None")
    
    log "=== Backup Report ==="
    log "Total backups: $backup_count"
    log "Total size: $total_size"
    log "Latest backup: $(basename "$latest_backup" 2>/dev/null || echo "None")"
    log "Retention policy: $RETENTION_DAYS days"
    log "===================="
}

# Send notification (if configured)
send_notification() {
    local status="$1"
    local message="$2"
    
    # Slack notification (if webhook URL is configured)
    if [[ -n "${SLACK_WEBHOOK_URL:-}" ]]; then
        local payload="{\"text\":\"TravianZ1 Database Backup $status: $message\"}"
        curl -X POST -H 'Content-type: application/json' \
            --data "$payload" \
            "$SLACK_WEBHOOK_URL" >/dev/null 2>&1 || true
    fi
    
    # Email notification (if configured)
    if [[ -n "${EMAIL_ALERTS:-}" ]] && command -v mail >/dev/null 2>&1; then
        echo "$message" | mail -s "TravianZ1 Database Backup $status" "$EMAIL_ALERTS" || true
    fi
}

# Main backup function
main() {
    log "Starting TravianZ1 database backup..."
    
    local start_time=$(date +%s)
    
    # Load configuration
    load_env
    
    # Run backup process
    check_prerequisites
    backup_database
    cleanup_old_backups
    generate_report
    
    local end_time=$(date +%s)
    local duration=$((end_time - start_time))
    
    success "Database backup completed successfully in ${duration}s"
    send_notification "SUCCESS" "Database backup completed in ${duration}s"
    
    log "Backup log saved to: $LOG_FILE"
}

# Handle script interruption
trap 'error "Backup interrupted"' INT TERM

# Show usage
usage() {
    echo "Usage: $0 [OPTIONS]"
    echo "Options:"
    echo "  -r, --retention DAYS    Set backup retention in days (default: 30)"
    echo "  -h, --help             Show this help message"
    exit 1
}

# Parse command line arguments
while [[ $# -gt 0 ]]; do
    case $1 in
        -r|--retention)
            RETENTION_DAYS="$2"
            shift 2
            ;;
        -h|--help)
            usage
            ;;
        *)
            error "Unknown option: $1"
            ;;
    esac
done

# Run main function
main "$@"
