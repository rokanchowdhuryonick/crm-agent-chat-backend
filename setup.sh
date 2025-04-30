#!/bin/bash
set -e

# Get the environment from command line or default to production
ENV=${1:-production}
echo "Setting up for environment: $ENV"

# Create necessary folders if they don't exist
mkdir -p docker/scripts

# Copy base .env file
cp html/ai-agent-crm-backend.aisapiens.online/.env.example html/ai-agent-crm-backend.aisapiens.online/.env

if [ -f "html/ai-agent-crm-backend.aisapiens.online/.env.$ENV" ]; then
  echo "Applying $ENV specific environment variables..."
  while IFS= read -r line || [[ -n "$line" ]]; do
    if [[ ! "$line" =~ ^# && -n "$line" ]]; then
      var_name=$(echo "$line" | cut -d= -f1)
      escaped_line=$(echo "$line" | sed 's/[\/&]/\\&/g')
      if grep -q "^$var_name=" html/ai-agent-crm-backend.aisapiens.online/.env; then
        # Replace existing variable
        sed -i "s/^$var_name=.*/$escaped_line/" html/ai-agent-crm-backend.aisapiens.online/.env
      else
        # Append new variable
        echo "$line" >> html/ai-agent-crm-backend.aisapiens.online/.env
      fi
    fi
  done < "html/ai-agent-crm-backend.aisapiens.online/.env.$ENV"
fi

if grep -q "^APP_KEY=$" html/ai-agent-crm-backend.aisapiens.online/.env.$ENV; then
  echo "Generating application encryption key..."
  APP_KEY="base64:$(openssl rand -base64 32)"
  # Escape special characters for sed
  APP_KEY_ESCAPED=$(echo "$APP_KEY" | sed 's/[\/&]/\\&/g')
  # Use escaped version in sed command
  sed -i "s/^APP_KEY=.*/APP_KEY=$APP_KEY_ESCAPED/" html/ai-agent-crm-backend.aisapiens.online/.env.$ENV
  # Also update the main .env file
  sed -i "s/^APP_KEY=.*/APP_KEY=$APP_KEY_ESCAPED/" html/ai-agent-crm-backend.aisapiens.online/.env
fi

if grep -q "^JWT_SECRET=$" html/ai-agent-crm-backend.aisapiens.online/.env.$ENV; then
  echo "Generating JWT secret key..."
  # Generate a random string for JWT_SECRET
  JWT_SECRET=$(openssl rand -base64 32)
  # Escape special characters for sed
  JWT_SECRET_ESCAPED=$(echo "$JWT_SECRET" | sed 's/[\/&+]/\\&/g')
  # Update both files
  sed -i "s/^JWT_SECRET=.*/JWT_SECRET=$JWT_SECRET_ESCAPED/" html/ai-agent-crm-backend.aisapiens.online/.env.$ENV
  sed -i "s/^JWT_SECRET=.*/JWT_SECRET=$JWT_SECRET_ESCAPED/" html/ai-agent-crm-backend.aisapiens.online/.env
else
  echo "Using existing JWT secret"
fi

# Restore database if a backup file is provided
restore_database() {
    if [ $# -ne 1 ]; then
        echo "Usage: $0 restore backup-file.sql.gz"
        exit 1
    fi
    
    echo "Restoring database from $1..."
    ./docker/scripts/restore-db.sh $1
}

if [ "$1" = "env" ]; then
    if [ -f "docker/env_info" ]; then
        cat docker/env_info
    else
        echo "Environment information not found"
    fi
    exit 0
fi

if [ "$1" = "backup" ]; then
    ENV=${2:-$(grep APP_ENV docker/env_info | cut -d= -f2)}
    ./docker/scripts/backup-db.sh $ENV
    exit 0
fi

if [ "$1" = "restore" ]; then
    restore_database $2
    exit 0
fi



# Export environment variables for docker-compose
export APP_ENV=$ENV
export APP_KEY=$(grep -E '^APP_KEY=' html/ai-agent-crm-backend.aisapiens.online/.env.$ENV | cut -d= -f2-)
export APP_DEBUG=$(grep -E '^APP_DEBUG=' html/ai-agent-crm-backend.aisapiens.online/.env.$ENV | cut -d= -f2)
export APP_URL=$(grep -E '^APP_URL=' html/ai-agent-crm-backend.aisapiens.online/.env.$ENV | cut -d= -f2)
export DB_CONNECTION=$(grep -E '^DB_CONNECTION=' html/ai-agent-crm-backend.aisapiens.online/.env.$ENV | cut -d= -f2)
export DB_HOST=$(grep -E '^DB_HOST=' html/ai-agent-crm-backend.aisapiens.online/.env.$ENV | cut -d= -f2 || echo "db")
export DB_PORT=$(grep -E '^DB_PORT=' html/ai-agent-crm-backend.aisapiens.online/.env.$ENV | cut -d= -f2 || echo "3306")
export DB_DATABASE=$(grep -E '^DB_DATABASE=' html/ai-agent-crm-backend.aisapiens.online/.env.$ENV | cut -d= -f2)
export DB_USERNAME=$(grep -E '^DB_USERNAME=' html/ai-agent-crm-backend.aisapiens.online/.env.$ENV | cut -d= -f2)
export DB_PASSWORD=$(grep -E '^DB_PASSWORD=' html/ai-agent-crm-backend.aisapiens.online/.env.$ENV | cut -d= -f2)
export JWT_SECRET=$(grep -E '^JWT_SECRET=' html/ai-agent-crm-backend.aisapiens.online/.env.$ENV | cut -d= -f2 || echo "")
export GOOGLE_CLOUD_KEY_FILE=$(grep -E '^GOOGLE_CLOUD_KEY_FILE=' html/ai-agent-crm-backend.aisapiens.online/.env.$ENV | cut -d= -f2 || echo "/var/www/html/ai-agent-crm-backend.aisapiens.online/credentials/ai-agent-chat-service-account.json")
export GOOGLE_CLOUD_PROJECT_ID=$(grep -E '^GOOGLE_CLOUD_PROJECT_ID=' html/ai-agent-crm-backend.aisapiens.online/.env.$ENV | cut -d= -f2 || echo "fitfloprod")
export GOOGLE_CLOUD_STORAGE_BUCKET=$(grep -E '^GOOGLE_CLOUD_STORAGE_BUCKET=' html/ai-agent-crm-backend.aisapiens.online/.env.$ENV | cut -d= -f2 || echo "")

echo "Setting script permissions..."
find docker/scripts -name "*.sh" -type f -exec chmod +x {} \;

# Start or restart containers with the appropriate environment
# Start containers
echo "Starting containers..."
docker-compose down
docker-compose build --no-cache
docker-compose up -d

# Allow some time for the containers to initialize
echo "Waiting for services to initialize..."
sleep 10

echo "Deployment for $ENV environment complete!"
echo "App URL: $APP_URL"

# Record the environment for future scripts
echo "APP_ENV=$ENV" > docker/env_info
echo "DEPLOY_TIMESTAMP=\"$(date)\"" >> docker/env_info
echo "Environment information saved to docker/env_info"