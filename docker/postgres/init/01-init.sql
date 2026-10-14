SELECT 'CREATE DATABASE moneyrecord_test'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'moneyrecord_test')\gexec
GRANT ALL PRIVILEGES ON DATABASE moneyrecord_test TO moneyrecord_usr;
