#!/bin/bash
set -e

echo "🚀 إعداد مدير المهام..."

# ── Backend ──────────────────────────────────────────────
echo ""
echo "📦 إعداد Backend (Laravel)..."
cd backend

if [ ! -f ".env" ]; then
  cp .env.example .env
  echo "✅ تم نسخ .env"
fi

composer install --no-interaction --prefer-dist --optimize-autoloader
php artisan key:generate --force
php artisan migrate --seed --force
php artisan storage:link --force

echo "✅ Backend جاهز!"

# ── Frontend ─────────────────────────────────────────────
echo ""
echo "🎨 إعداد Frontend (Vue 3)..."
cd ../frontend

if [ ! -f ".env" ]; then
  cp .env.example .env
  echo "✅ تم نسخ .env"
fi

npm install
npm run build

echo ""
echo "✅ ===================== الإعداد مكتمل! ====================="
echo ""
echo "▶  تشغيل Backend:  cd backend && php artisan serve"
echo "▶  تشغيل Frontend: cd frontend && npm run dev"
echo ""
echo "🔑 بيانات الدخول:"
echo "   مدير:  admin@taskmanager.com / password"
echo "   عميل:  client1@example.com / password"
echo ""
