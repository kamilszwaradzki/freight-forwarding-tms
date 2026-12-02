#!/usr/bin/env bash
# One-time bootstrap of the Symfony app inside backend/.
# Runs in the php container (make init). Our own files in backend/ (config, src modules,
# QA configs) are kept: the skeleton is copied around them, never over them.
set -euo pipefail

cd /app

# Safe to re-run: the skeleton is created once, the package steps are idempotent.
if [ ! -f backend/composer.json ]; then
    rm -rf /tmp/skeleton
    composer create-project symfony/skeleton:"7.4.*" /tmp/skeleton --no-interaction
    rsync -a --ignore-existing /tmp/skeleton/ backend/
    rm -rf /tmp/skeleton
fi

cd backend

# Infrastructure lives in the root docker-compose.yml, not in recipe-generated compose files.
composer config extra.symfony.docker false
composer config --no-plugins allow-plugins.phpstan/extension-installer true

composer require --no-interaction \
    symfony/orm-pack \
    symfony/messenger symfony/doctrine-messenger \
    symfony/security-bundle symfony/rate-limiter \
    symfony/validator symfony/serializer symfony/property-access symfony/uid \
    symfony/monolog-bundle \
    nelmio/api-doc-bundle symfony/twig-bundle symfony/asset

composer require --dev --no-interaction \
    symfony/test-pack \
    dama/doctrine-test-bundle zenstruck/foundry \
    phpstan/phpstan phpstan/extension-installer phpstan/phpstan-symfony phpstan/phpstan-doctrine \
    friendsofphp/php-cs-fixer \
    deptrac/deptrac

echo
echo "Done. Next: make migrate && make qa"
