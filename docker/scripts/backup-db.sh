#!/bin/bash
# Database backup script for docker

# Set variables
TIMESTAMP=$(date +"%Y%m%d_%H%M%S")
BACKUP_DIR="/home/sianfitflo/docker-projects/customer-agent-chat-app/docker/backups/mysql"
CONTAINER="laravel-db"
DB_NAME="customer_agent_chat_app"
RETENTION_DAYS=14

# Get deployed environment (production, development, etc.)
if [ -f "/home/sianfitflo/docker-projects/customer-agent-chat-app/docker/env_info" ]; then
    source "/home/sianfitflo/docker-projects/customer-agent-chat-app/docker/env_info"
    DEPLOYED_ENV=${APP_ENV:-production}
else
    DEPLOYED_ENV="production"  # Default to production if env_info doesn't exist
fi

# Allow override through command-line parameter
ENV=${1:-$DEPLOYED_ENV}
echo "Using environment: $ENV"

# Create backup directory if it doesn't exist
mkdir -p $BACKUP_DIR

# Create the backup
echo "Creating backup of $DB_NAME database..."
# Source environment variables from the correct environment file
source "/home/sianfitflo/docker-projects/customer-agent-chat-app/html/ai-agent-crm-backend.aisapiens.online/.env.$ENV"

docker exec $CONTAINER mysqldump \
  -u "$DB_USERNAME" \
  -p"$DB_PASSWORD" \
  --single-transaction \
  --routines \
  --triggers \
  --events \
  --no-tablespaces \
  $DB_NAME | gzip > $BACKUP_DIR/$DB_NAME-$ENV-$TIMESTAMP.sql.gz

# Verify the backup was created successfully
if [ $? -eq 0 ]; then
    echo "Backup created successfully: $BACKUP_DIR/$DB_NAME-$ENV-$TIMESTAMP.sql.gz"
     # Optional: Add backup size to log
    BACKUP_SIZE=$(du -h "$BACKUP_DIR/$DB_NAME-$ENV-$TIMESTAMP.sql.gz" | cut -f1)
    
    # Log with datetime and filename
    echo "[$(date +"%Y-%m-%d %H:%M:%S")] File: $BACKUP_FILE | Size: $BACKUP_SIZE" >> $BACKUP_DIR/backup_success.log
else
    echo "Backup failed!"
    echo "[$(date +"%Y-%m-%d %H:%M:%S")] Backup operation failed" >> $BACKUP_DIR/backup_failures.log
    # You could add notification here (email, Slack, etc.)
    # exit 1
fi

# Remove backups older than retention period
find $BACKUP_DIR -name "*.sql.gz" -type f -mtime +$RETENTION_DAYS -delete
echo "Removed backups older than $RETENTION_DAYS days"