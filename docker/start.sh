#!/bin/sh
# Container start for Render. Product, store and avatar media live on the
# "public" disk (storage/app/public). It must be a persistent disk mounted at
# /var/www/html/storage/app/public, or uploads are lost on every redeploy.
set -e

cd /var/www/html

# The mount (or an empty image) may not contain the expected folders yet.
mkdir -p storage/app/public/products storage/app/private
chown -R www-data:www-data storage/app/public storage/app/private
chmod -R ug+rwX storage/app/public storage/app/private

# public/storage is gitignored, so it never exists in a fresh build. Without it
# every /storage/... product image URL falls through to Laravel and 404s.
if [ ! -L public/storage ]; then
    rm -rf public/storage
    ln -s ../storage/app/public public/storage
fi

exec apache2-foreground
