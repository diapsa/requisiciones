#!/bin/bash

# Requisiciones Deployment Script
# Deploys the application on the server.
# Usage: ./deploy.sh [project_path]
#
# Optional environment variables:
#   DEPLOY_HOME    HOME of the site's user (defaults to the home of the user running the script)
#   NODE_VERSION   Node version installed with NVM (defaults to v22.17.0)
#   COMPOSER_PATH  Path to composer when it is not in the PATH
#   PHP_PATH       Path to php (defaults to cPanel's PHP 8.4, then to the php in the PATH)

set -e  # Exit on any error

# ——— 1. Set HOME and COMPOSER_HOME ———
# When a webhook triggers the deployment, HOME may be empty or belong to another user;
# NVM, Composer and Puppeteer's Chrome live in the site user's HOME.
DEFAULT_HOME=$(getent passwd "$(id -un)" 2>/dev/null | cut -d: -f6)
export HOME=${DEPLOY_HOME:-${DEFAULT_HOME:-$HOME}}
export COMPOSER_HOME="$HOME/.composer"
mkdir -p "$COMPOSER_HOME"

# ——— 2. Load NVM and put node/npm in the PATH ———
NODE_VERSION=${NODE_VERSION:-"v22.17.0"}
export NVM_DIR="$HOME/.nvm"
[ -s "$NVM_DIR/nvm.sh" ] && . "$NVM_DIR/nvm.sh"
export PATH="$NVM_DIR/versions/node/$NODE_VERSION/bin:$PATH"

# ——— 3. Make sure node and npm are executable ———
chmod u+x \
  "$NVM_DIR/versions/node/$NODE_VERSION/bin/node" \
  "$NVM_DIR/versions/node/$NODE_VERSION/bin/npm" \
  "$NVM_DIR/versions/node/$NODE_VERSION/lib/node_modules/npm/bin/npm-cli.js" \
  2>/dev/null || echo "WARNING: could not chmod +x node/npm" >&2

# ——— 4. NPM cache ———
export NPM_CONFIG_CACHE="$HOME/.npm"
export NPM_CONFIG_PREFIX="$HOME/.npm-global"
mkdir -p "$NPM_CONFIG_CACHE" "$NPM_CONFIG_PREFIX"

# Configuration
PROJECT_PATH=${1:-"."}
LOG_FILE="$PROJECT_PATH/storage/logs/deployment.log"

# Command paths - can be overridden by environment variables
COMPOSER_CMD=${COMPOSER_PATH:-"composer"}
PHP_CMD=${PHP_PATH:-"php"}
NPM_CMD="npm"

# Oldest PHP the dependencies accept (see vendor/composer/platform_check.php)
MIN_PHP_VERSION="8.4.1"

# Find a command in the PATH or in common locations
find_command() {
    local cmd_name=$1
    local common_paths=("${@:2}")

    if command -v "$cmd_name" >/dev/null 2>&1; then
        echo "$cmd_name"
        return 0
    fi

    for path in "${common_paths[@]}"; do
        if [ -x "$path" ]; then
            echo "$path"
            return 0
        fi
    done

    return 1
}

# Find a PHP that is new enough: on cPanel the php in the PATH can be older than the site's.
# With PHP_PATH only that one is tried, so a wrong path is reported instead of being replaced silently.
find_php() {
    local candidates=("/opt/cpanel/ea-php84/root/usr/bin/php" "php" "/usr/local/bin/php" "/usr/bin/php")

    if [ -n "${PHP_PATH:-}" ]; then
        candidates=("$PHP_PATH")
    fi

    for candidate in "${candidates[@]}"; do
        if command -v "$candidate" >/dev/null 2>&1 \
            && "$candidate" -r "exit(version_compare(PHP_VERSION, '$MIN_PHP_VERSION', '>=') ? 0 : 1);" >/dev/null 2>&1; then
            echo "$candidate"
            return 0
        fi
    done

    return 1
}

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m'

log() {
    echo -e "${BLUE}[$(date '+%Y-%m-%d %H:%M:%S')]${NC} $1" | tee -a "$LOG_FILE"
}

log_success() {
    echo -e "${GREEN}[$(date '+%Y-%m-%d %H:%M:%S')] SUCCESS:${NC} $1" | tee -a "$LOG_FILE"
}

log_error() {
    echo -e "${RED}[$(date '+%Y-%m-%d %H:%M:%S')] ERROR:${NC} $1" | tee -a "$LOG_FILE"
}

log_warning() {
    echo -e "${YELLOW}[$(date '+%Y-%m-%d %H:%M:%S')] WARNING:${NC} $1" | tee -a "$LOG_FILE"
}

# If a step fails while the site is in maintenance mode, bring it back up instead of leaving it down
IN_MAINTENANCE=false

bring_site_up() {
    if [ "$IN_MAINTENANCE" = true ]; then
        $PHP_CMD artisan up >/dev/null 2>&1 && log_warning "The site was brought back up after the error"
        IN_MAINTENANCE=false
    fi
}

handle_error() {
    log_error "Deployment failed at step: $1"
    log_error "Exit code: $2"
    bring_site_up
    exit 1
}

command_exists() {
    command -v "$1" >/dev/null 2>&1
}

deploy() {
    if [ ! -d "$PROJECT_PATH" ]; then
        echo "ERROR: Project directory does not exist: $PROJECT_PATH" >&2
        exit 1
    fi

    cd "$PROJECT_PATH" || handle_error "Change directory" $?
    PROJECT_PATH=$(pwd)
    LOG_FILE="$PROJECT_PATH/storage/logs/deployment.log"
    mkdir -p "$(dirname "$LOG_FILE")"

    log "Starting deployment process..."
    log "Project path: $PROJECT_PATH"
    log "HOME: $HOME"

    log "Checking required commands..."

    if ! command_exists git; then
        log_error "git command not found"
        exit 1
    fi

    if ! COMPOSER_CMD=$(find_command "$COMPOSER_CMD" "/opt/cpanel/composer/bin/composer" "/usr/local/bin/composer" "/usr/bin/composer"); then
        log_error "composer command not found"
        exit 1
    fi
    log "Using composer: $COMPOSER_CMD"

    if ! PHP_CMD=$(find_php); then
        log_error "PHP $MIN_PHP_VERSION or newer not found${PHP_PATH:+ at PHP_PATH ($PHP_PATH)}"
        exit 1
    fi
    log "Using PHP: $PHP_CMD ($($PHP_CMD -r 'echo PHP_VERSION;'))"

    # The Vite build runs `php artisan wayfinder:generate`, so php must be in the PATH
    if [[ "$PHP_CMD" == */* ]]; then
        export PATH="$(dirname "$PHP_CMD"):$PATH"
    fi

    # Without npm there is no frontend build and no Puppeteer for the PDFs, so stop here
    if ! command_exists npm || ! npm --version >/dev/null 2>&1; then
        log_error "npm is not available: it is needed to build the frontend and generate the PDFs"
        exit 1
    fi
    NPM_CMD=$(command -v npm)
    log "Using NPM: $NPM_CMD ($($NPM_CMD --version)), Node $(node --version)"

    log_success "Command check completed"

    # Step 1: Git pull
    log "Step 1: Pulling latest changes..."
    git pull --ff-only || handle_error "Git pull" $?
    log_success "Git pull completed ($(git log -1 --format='%h %s'))"

    # Step 2: Composer install, without development packages
    log "Step 2: Installing PHP dependencies..."
    $COMPOSER_CMD install --no-interaction --prefer-dist --optimize-autoloader --no-dev 2>&1 || handle_error "Composer install" $?
    log_success "Composer install completed"

    # Step 3: Maintenance mode while the database changes
    log "Step 3: Putting the site in maintenance mode..."
    $PHP_CMD artisan down --retry=15 || handle_error "Maintenance mode" $?
    IN_MAINTENANCE=true
    log_success "Site in maintenance mode"

    # Step 4: Database migration
    log "Step 4: Running database migrations..."
    $PHP_CMD artisan migrate --force || handle_error "Database migration" $?
    log_success "Database migrations completed"

    # Step 5: Clear the caches of the previous release.
    # It goes before the build: Wayfinder generates the frontend routes from the route cache,
    # and with the old one the build fails as soon as a release adds a route.
    log "Step 5: Clearing Laravel caches..."
    $PHP_CMD artisan optimize:clear || handle_error "Optimize clear" $?
    log_success "Laravel caches cleared"

    # Step 6: Exact NPM install from package-lock.json (it also downloads Puppeteer's Chrome)
    log "Step 6: Installing frontend dependencies..."
    $NPM_CMD ci || handle_error "NPM install" $?
    log_success "NPM install completed"

    # Step 7: Build assets
    log "Step 7: Building frontend assets..."
    $NPM_CMD run build 2>&1 || handle_error "NPM build" $?
    log_success "Frontend build completed"

    # Step 8: Remove only the development dependencies.
    # node_modules is not deleted entirely: the PDFs are generated with Browsershot, which runs Puppeteer from there.
    log "Step 8: Removing frontend development dependencies..."
    $NPM_CMD prune --omit=dev || log_warning "Could not prune development dependencies (this is usually fine)"
    log_success "Cleanup completed"

    # Step 9: Optimizing application and caching configurations
    log "Step 9: Optimizing application and caching configurations..."
    $PHP_CMD artisan optimize || handle_error "Optimize application" $?
    log_success "Application optimized and caches generated"

    # Step 10: Restart the queue workers (PDFs and emails) so they pick up the new code
    log "Step 10: Restarting Laravel queue workers..."
    $PHP_CMD artisan queue:restart || handle_error "Queue restart" $?
    log_success "Laravel queue workers restarted successfully"

    # Step 11: Leave maintenance mode
    log "Step 11: Bringing the site back up..."
    $PHP_CMD artisan up || handle_error "Bring site up" $?
    IN_MAINTENANCE=false
    log_success "Site is up"

    log_success "Deployment completed successfully!"
    return 0
}

echo "========================================="
echo "Requisiciones Deployment Script"
echo "========================================="

deploy

exit 0
