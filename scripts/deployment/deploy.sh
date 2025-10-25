#!/bin/bash

# TravianZ1 Production Deployment Script
# Version: 1.0
# Author: TravianZ1 DevOps Team

set -euo pipefail

# Configuration
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "$SCRIPT_DIR/../.." && pwd)"
LOG_FILE="$PROJECT_ROOT/logs/deployment-$(date +%Y%m%d-%H%M%S).log"

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Logging function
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

# Check prerequisites
check_prerequisites() {
    log "Checking prerequisites..."
    
    # Check if Docker is running
    if ! docker info >/dev/null 2>&1; then
        error "Docker is not running. Please start Docker and try again."
    fi
    
    # Check if Docker Compose is available
    if ! command -v docker-compose >/dev/null 2>&1; then
        error "Docker Compose is not installed."
    fi
    
    # Check if .env file exists
    if [[ ! -f "$PROJECT_ROOT/.env" ]]; then
        error ".env file not found. Please copy .env.example to .env and configure it."
    fi
    
    success "Prerequisites check passed"
}

# Backup current deployment
backup_current() {
    log "Creating backup of current deployment..."
    
    local backup_dir="$PROJECT_ROOT/storage/backups/deployment-$(date +%Y%m%d-%H%M%S)"
    mkdir -p "$backup_dir"
    
    # Backup database
    if docker-compose ps db | grep -q "Up"; then
        log "Backing up database..."
        docker-compose exec -T db mysqldump -u root -p"${DB_ROOT_PASS}" "${DB_NAME}" > "$backup_dir/database.sql"
        success "Database backup completed"
    fi
    
    # Backup uploaded files
    if [[ -d "$PROJECT_ROOT/storage/uploads" ]]; then
        log "Backing up uploaded files..."
        cp -r "$PROJECT_ROOT/storage/uploads" "$backup_dir/"
        success "Files backup completed"
    fi
    
    echo "$backup_dir" > "$PROJECT_ROOT/storage/backups/latest-backup.txt"
    success "Backup completed: $backup_dir"
}

# Run tests
run_tests() {
    log "Running tests..."
    
    # Install dependencies
    if [[ -f "$PROJECT_ROOT/composer.json" ]]; then
        docker-compose exec -T web composer install --no-dev --optimize-autoloader
    fi
    
    # Run PHPUnit tests
    if [[ -f "$PROJECT_ROOT/phpunit.xml.dist" ]]; then
        docker-compose exec -T web ./vendor/bin/phpunit --configuration phpunit.xml.dist
        success "Tests passed"
    else
        warning "No test configuration found, skipping tests"
    fi
}

# Deploy application
deploy_application() {
    log "Deploying application..."
    
    # Pull latest images
    log "Pulling latest Docker images..."
    docker-compose pull
    
    # Build application
    log "Building application..."
    docker-compose build --no-cache
    
    # Start services
    log "Starting services..."
    docker-compose up -d
    
    # Wait for services to be ready
    log "Waiting for services to be ready..."
    sleep 30
    
    # Check service health
    if ! docker-compose ps | grep -q "Up"; then
        error "Some services failed to start"
    fi
    
    success "Application deployed successfully"
}

# Run database migrations
run_migrations() {
    log "Running database migrations..."
    
    # Check if migration script exists
    if [[ -f "$PROJECT_ROOT/scripts/migration/migrate.php" ]]; then
        docker-compose exec -T web php scripts/migration/migrate.php
        success "Database migrations completed"
    else
        warning "No migration script found, skipping migrations"
    fi
}

# Verify deployment
verify_deployment() {
    log "Verifying deployment..."
    
    # Check if web service is responding
    local max_attempts=30
    local attempt=1
    
    while [[ $attempt -le $max_attempts ]]; do
        if curl -f -s "http://localhost:${APP_PORT:-8080}/health" >/dev/null 2>&1; then
            success "Health check passed"
            break
        fi
        
        if [[ $attempt -eq $max_attempts ]]; then
            error "Health check failed after $max_attempts attempts"
        fi
        
        log "Health check attempt $attempt/$max_attempts failed, retrying..."
        sleep 10
        ((attempt++))
    done
    
    # Check database connectivity
    if docker-compose exec -T db mysql -u "${DB_USER}" -p"${DB_PASS}" -e "SELECT 1" "${DB_NAME}" >/dev/null 2>&1; then
        success "Database connectivity verified"
    else
        error "Database connectivity check failed"
    fi
}

# Cleanup old resources
cleanup() {
    log "Cleaning up old resources..."
    
    # Remove unused Docker images
    docker image prune -f
    
    # Remove old backups (keep last 7 days)
    find "$PROJECT_ROOT/storage/backups" -type d -name "deployment-*" -mtime +7 -exec rm -rf {} + 2>/dev/null || true
    
    success "Cleanup completed"
}

# Main deployment function
main() {
    log "Starting TravianZ1 deployment..."
    
    # Source environment variables
    if [[ -f "$PROJECT_ROOT/.env" ]]; then
        set -a
        source "$PROJECT_ROOT/.env"
        set +a
    fi
    
    # Create logs directory if it doesn't exist
    mkdir -p "$(dirname "$LOG_FILE")"
    
    # Run deployment steps
    check_prerequisites
    backup_current
    run_tests
    deploy_application
    run_migrations
    verify_deployment
    cleanup
    
    success "Deployment completed successfully!"
    log "Deployment log saved to: $LOG_FILE"
}

# Handle script interruption
trap 'error "Deployment interrupted"' INT TERM

# Run main function
main "$@"
