SELECT 'CREATE DATABASE recapp_test'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'recapp_test')\gexec
