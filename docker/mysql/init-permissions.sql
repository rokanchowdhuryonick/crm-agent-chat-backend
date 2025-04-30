-- Grant necessary permissions for backup operations
GRANT SELECT, SHOW VIEW, TRIGGER, CREATE ROUTINE, 
EXECUTE, EVENT ON `customer_agent_chat_app`.* TO 'dbuser'@'%';
FLUSH PRIVILEGES;