#!/bin/bash

echo "🐘 Starting test database..."
docker-compose -f docker-compose.test.yml up -d

echo "⏳ Waiting for PostgreSQL..."
sleep 3

echo "🔄 Running migrations..."
php artisan migrate:fresh --env=testing --quiet

echo "🧪 Running tests..."
php artisan test

echo "🧹 Stopping test database..."
docker-compose -f docker-compose.test.yml down