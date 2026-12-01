#!/usr/bin/env bash
set -euo pipefail

SERVER_HOST="103.164.231.55"
SERVER_PORT="5615"
SERVER_USER="root"
REMOTE_APP="/var/www/jastip-store"
TMP_TAR="/tmp/jastip-code-update.tar.gz"

cleanup() {
  rm -f "$TMP_TAR"
}
trap cleanup EXIT

echo "=================================================="
echo "  UPDATE KODE + MIGRASI AMAN KE SERVER (TANPA RESET DB)"
echo "=================================================="

echo "[1/3] Mengemas file kode & migrasi yang diperbarui..."
COPYFILE_DISABLE=1 tar -czf "$TMP_TAR" \
  database/migrations/2026_11_30_000001_add_final_receipt_settlement_fields_to_orders_table.php \
  app/Models/Order.php \
  app/Models/Admin.php \
  app/Models/Jastiper.php \
  app/Models/Merchant.php \
  app/Models/Wilayah.php \
  app/Services/IndonesiaLocationService.php \
  app/Services/KomisiService.php \
  app/Services/OrderExpirationService.php \
  app/Services/WebPushService.php \
  app/Http/Controllers/DashboardController.php \
  app/Http/Controllers/AdminMerchantController.php \
  app/Http/Controllers/AdminMutationController.php \
  app/Http/Controllers/Merchant/MerchantDashboardController.php \
  app/Http/Controllers/Customer/LocationController.php \
  app/Http/Controllers/Customer/MerchantController.php \
  app/Http/Controllers/Customer/SearchController.php \
  app/Http/Controllers/Customer/CartController.php \
  resources/views/layouts/header.blade.php \
  resources/views/layouts/support.blade.php \
  resources/views/admin/merchants/index.blade.php \
  resources/views/admin/mutations/index.blade.php \
  resources/views/admin/dashboard.blade.php \
  resources/views/merchant/profile.blade.php \
  resources/views/customer/food/index.blade.php \
  resources/views/customer/food/nearby.blade.php \
  resources/views/customer/mart/index.blade.php \
  resources/views/customer/cart/index.blade.php \
  resources/views/customer/search.blade.php \
  resources/views/components/customer/⚡create-order-form.blade.php \
  resources/views/components/jastiper/⚡jastiper-area-settings.blade.php \
  resources/views/dashboard/jastiper.blade.php \
  resources/views/dashboard/customer.blade.php \
  resources/views/customer/orders/show.blade.php \
  tests/Feature/IndonesiaLocationDetectionTest.php \
  tests/Feature/RetailMartSameCityFilterTest.php \
  tests/Feature/FullPaymentAndReceiptSettlementTest.php \
  tests/Feature/ServiceEntryAndNavigationFlowTest.php \
  tests/Feature/PwaWebPushNotificationTest.php \
  tests/Feature/JastiperCityAdaptiveCheckinTest.php \
  tests/Feature/AdminDashboardDaysFilterTest.php \
  tests/Feature/PartnerMerchantFullCheckoutTest.php \
  tests/Feature/UnifiedCartTest.php \
  tests/Feature/JastipWorkflowTest.php \
  tests/Feature/DirectBookingLiveOfflineGuardTest.php \
  tests/Feature/JastipDirectBookingTest.php

echo "[2/3] Mengirim update kode ke server (masukkan password SSH jika diminta)..."
scp -P "$SERVER_PORT" "$TMP_TAR" "${SERVER_USER}@${SERVER_HOST}:/tmp/jastip-code-update.tar.gz"

echo "[3/3] Mengekstrak ke $REMOTE_APP, menjalankan migrasi aman, dan membersihkan cache Laravel..."
ssh -t -p "$SERVER_PORT" "${SERVER_USER}@${SERVER_HOST}" "
  set -e
  cd $REMOTE_APP
  tar -xzf /tmp/jastip-code-update.tar.gz -C $REMOTE_APP
  rm -f /tmp/jastip-code-update.tar.gz
  php artisan migrate --force
  php artisan optimize:clear
  echo 'Update kode & migrasi selesai!'
"

echo "=================================================="
echo "  SELESAI! Silakan refresh browser."
echo "=================================================="
