#!/bin/bash
# Database restore script

if [ $# -ne 1 ]; then
    echo "Usage: $0 backup-file.sql.gz"
    exit 1
fi

BACKUP_FILE=$1
CONTAINER="laravel-db"
DB_NAME="customer_agent_chat_app"

# Determine environment to use
if [ -f "/home/sianfitflo/docker-projects/customer-agent-chat-app/docker/env_info" ]; then
    source "/home/sianfitflo/docker-projects/customer-agent-chat-app/docker/env_info"
    ENV=${APP_ENV:-production}
else
    ENV="production"
fi

# Source environment variables
source "/home/sianfitflo/docker-projects/customer-agent-chat-app/html/ai-agent-crm-backend.aisapiens.online/.env.$ENV"

echo "Restoring $BACKUP_FILE to $DB_NAME database..."

# Try with regular user first (preferred)
gzip -dc $BACKUP_FILE | docker exec -i $CONTAINER mysql -u "$DB_USERNAME" -p"$DB_PASSWORD" $DB_NAME
RESULT=$?

# If that fails, try with root (fallback)
if [ $RESULT -ne 0 ]; then
    echo "Restore with regular user failed, trying with root..."
    gzip -dc $BACKUP_FILE | docker exec -i $CONTAINER mysql -u root -p"$DB_ROOT_PASSWORD" $DB_NAME
    RESULT=$?
fi

if [ $RESULT -eq 0 ]; then
    echo "Restore completed successfully!"
else
    echo "Restore failed!"
    exit 1
fi