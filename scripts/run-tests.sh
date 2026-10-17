#!/usr/bin/env bash
#
# Jalankan test suite KANTIN dengan aman.
#
# Kenapa perlu script ini?
#   Produksi memakai `php artisan config:cache` + `route:cache`. Cache config
#   "mengunci" env produksi (DB mysql, APP_ENV=production, reCAPTCHA terisi),
#   sehingga `php artisan test` TANPA membersihkan cache akan menembak DB
#   produksi dan gagal pada test auth (reCAPTCHA).
#
# Script ini:
#   1. Membersihkan config/route/view cache.
#   2. Menjalankan test dengan env testing (sqlite :memory:, lihat phpunit.xml).
#   3. Memulihkan cache produksi setelah selesai (apapun hasilnya).
#
# Pemakaian:  bash scripts/run-tests.sh [opsi php artisan test tambahan]
#
set -uo pipefail

cd "$(dirname "$0")/.." || exit 1

echo ">> Membersihkan cache (config, route, view)..."
php artisan config:clear >/dev/null 2>&1
php artisan route:clear  >/dev/null 2>&1
php artisan view:clear   >/dev/null 2>&1

echo ">> Menjalankan test suite..."
php artisan test "$@"
STATUS=$?

echo ""
echo ">> Memulihkan cache produksi..."
php artisan config:cache >/dev/null 2>&1
php artisan route:cache  >/dev/null 2>&1
php artisan view:cache   >/dev/null 2>&1

exit $STATUS
