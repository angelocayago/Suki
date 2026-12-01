#!/usr/bin/env bash
# Runs the suite with the disposable /tmp storage dirs the tests require.
set -u
cd "$(dirname "$0")/.."
T=$(mktemp -d /tmp/suki-tests.XXXX); mkdir -p "$T/storage"/{app/public,framework/{cache/data,sessions,views,testing},logs}
export LARAVEL_STORAGE_PATH="$T/storage"
for v in SELLER_COMPLAINTS_CHECK_DIR SELLER_FORM_CHECK_DIR SELLER_HEADER_CHECK_DIR SELLER_INBOX_CHECK_DIR SELLER_PROFILE_CHECK_DIR SELLER_REPORT_CHECK_DIR SELLER_RETURNS_CHECK_DIR SELLER_REVIEWS_CHECK_DIR SELLER_SALES_CHECK_DIR SELLER_VOUCHER_CHECK_DIR SELLER_WALLET_CHECK_DIR INVENTORY_RENDER_DIR STOREFRONT_RENDER_DIR; do d="$T/$v"; mkdir -p "$d"; export $v="$d"; done
export DB_CONNECTION=sqlite DB_DATABASE=:memory: DB_URL=
export APP_KEY=${APP_KEY:-base64:$(head -c32 /dev/urandom | base64)}
php -d memory_limit=2G -d upload_max_filesize=6M -d post_max_size=40M -d max_file_uploads=20 vendor/bin/phpunit --no-coverage "$@"
