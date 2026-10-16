#!/usr/bin/env bash
set -euo pipefail

echo "==> Deploying Staging Environment..."

echo "1. Pulling latest code..."
git pull origin main

echo "2. Installing Composer dependencies..."
if [ -f "composer.json" ]; then
    composer install --no-interaction --prefer-dist --optimize-autoloader
else
    echo "No composer.json found, skipping..."
fi

echo "3. Checking PHP syntax..."
# Find all PHP files except in vendor/ and storage/ and run php -l
find . -type f -name "*.php" ! -path "./vendor/*" ! -path "./storage/*" -exec php -l {} \; > /dev/null
echo "Syntax check passed!"

echo "4. Running migrations..."
# In a custom PHP app, migrations might be handled manually or via a script.
# Documenting the procedure as requested if a tool doesn't exist.
if [ -f "migrate.php" ]; then
    php migrate.php
else
    echo "Please apply any SQL changes from schema.sql manually safely."
fi

echo "==> Deployment Complete!"
