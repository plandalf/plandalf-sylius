#!/bin/bash
set -eu
cd "$(dirname "$0")"
php tests/run.php
composer validate --strict
export SYLIUS_VENDOR="${SYLIUS_VENDOR:-$PWD/.sandbox/shop/vendor}"
"$SYLIUS_VENDOR/bin/phpunit" --no-configuration --do-not-cache-result tests/ShopTest.php
"$SYLIUS_VENDOR/bin/ecs" check
"$SYLIUS_VENDOR/bin/phpstan" analyse -l max --memory-limit=1G --no-progress src migrations
