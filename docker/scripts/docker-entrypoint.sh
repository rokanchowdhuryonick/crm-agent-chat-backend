#!/bin/bash
set -e

# Wait for database to be ready
echo "Waiting for MySQL to be available..."
/usr/local/bin/wait-for-it.sh db:3306 -t 60

# Go to application directory
cd /var/www/html/ai-agent-crm-backend.aisapiens.online

# Check if APP_KEY exists and is not empty
if [ -z "$APP_KEY" ] || ! grep -q "^APP_KEY=" .env || grep -q "^APP_KEY=$" .env; then
    echo "Generating application key..."
    php artisan key:generate --force
fi

# Check if storage permissions are set correctly
chown -R www-data:www-data /var/www/html/ai-agent-crm-backend.aisapiens.online/storage
chmod -R 775 /var/www/html/ai-agent-crm-backend.aisapiens.online/storage
chown -R www-data:www-data /var/www/html/ai-agent-crm-backend.aisapiens.online/bootstrap/cache
chmod -R 775 /var/www/html/ai-agent-crm-backend.aisapiens.online/bootstrap/cache

echo "Setting log permissions..."
touch /var/www/html/ai-agent-crm-backend.aisapiens.online/storage/logs/laravel.log
chmod 666 /var/www/html/ai-agent-crm-backend.aisapiens.online/storage/logs/laravel.log
chmod -R 775 /var/www/html/ai-agent-crm-backend.aisapiens.online/storage/logs

# Install dependencies if they're not already installed
if [ ! -d "vendor" ] || [ -z "$(ls -A vendor)" ]; then
    echo "Installing composer dependencies..."
    composer install --no-interaction --optimize-autoloader
fi

# Install NPM dependencies and build front-end assets if needed
if [ -f "package.json" ]; then
    if [ ! -d "node_modules" ] || [ -z "$(ls -A node_modules)" ]; then
        echo "Installing npm dependencies..."
        npm install
    fi

    if [ ! -d "public/build" ] || [ -z "$(ls -A public/build)" ]; then
        echo "Building front-end assets..."
        npm run build
    fi
fi

# Create storage symbolic link if it doesn't exist
if [ ! -L "/var/www/html/ai-agent-crm-backend.aisapiens.online/public/storage" ]; then
    echo "Creating storage symbolic link..."
    php artisan storage:link --force
fi

# Run Laravel commands based on the environment
if [ "$APP_ENV" = "production" ]; then
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
    php artisan migrate --force
else
    php artisan optimize:clear
    php artisan migrate
fi

# Check if admin user exists
echo "Checking if admin user exists..."
ADMIN_EXISTS=$(php artisan tinker --execute="echo App\Models\User::where('email', 'hello@rokanbd.cf')->exists() ? 'true' : 'false';")
echo "Admin check result: $ADMIN_EXISTS"

# Run AdminUserSeeder if admin doesn't exist
if [[ "$ADMIN_EXISTS" == "true" ]]; then
    echo "Admin user already exists, skipping creation"
else
    echo "Creating admin user..."
    php artisan db:seed --class=Database\\Seeders\\AdminUserSeeder --force || echo "Failed to create admin user, may already exist"
fi

# Start Nginx and PHP-FPM
service nginx start
php-fpm &

# Start Supervisor for the queue worker (in foreground)
supervisord -n -c /etc/supervisor/conf.d/supervisord.conf