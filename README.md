# 🗂️ مدير المهام — Freelance Task Manager

نظام متكامل لإدارة المشاريع والمهام وتتبع الوقت وإنشاء الفواتير للفريلانسر.

---

## 🚀 الميزات

| الميزة | الوصف |
|--------|--------|
| 🔐 نظام المصادقة | تسجيل دخول للأدمن والعملاء عبر Sanctum |
| ✅ إدارة المهام | قائمة / كانبان / تقويم مع تتبع الحالة والأولوية |
| ⏱️ تتبع الوقت | مؤقت لحظي + إدخال يدوي + سعر الساعة لكل مهمة |
| 🧾 الفواتير | إنشاء / تعديل بنود / تحكم في الساعات / حالات الفاتورة |
| 📊 الإحصائيات | رسوم بيانية للساعات والأرباح اليومية/الأسبوعية/الشهرية |
| 📓 اليوميات | دفتر يومي لتسجيل المهام والملاحظات |
| 📝 الملاحظات | ملاحظات سريعة مع ربطها بالمهام |
| 🔔 الإشعارات | تنبيه عند اكتمال مهمة أو تجاوز ميزانية عميل |
| 💬 التعليقات | محادثة بين الأدمن والعميل على كل مهمة |
| 📱 PWA | تثبيت كتطبيق موبايل + استقبال إشعارات |
| 🌙 الوضع الداكن | دعم الوضع الداكن والفاتح |
| 🌐 عربي RTL | واجهة عربية كاملة |

---

## 🛠️ المتطلبات

### Backend
- PHP >= 8.2
- Composer
- MySQL >= 8.0
- Laravel 11

### Frontend
- Node.js >= 18
- npm >= 9

---

## ⚡ خطوات التثبيت

### 1. تحضير قاعدة البيانات
```sql
CREATE DATABASE task_manager CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 2. إعداد Backend

```bash
cd backend

# نسخ ملف البيئة
cp .env.example .env

# تعديل .env بمعلومات قاعدة البيانات
# DB_DATABASE=task_manager
# DB_USERNAME=root
# DB_PASSWORD=your_password

# تثبيت الحزم
composer install

# توليد المفتاح
php artisan key:generate

# رفع Migration وتشغيل Seeder
php artisan migrate --seed

# رفع رابط التخزين
php artisan storage:link

# تشغيل الخادم
php artisan serve
```

> الخادم يعمل على: `http://localhost:8000`

### 3. إعداد Frontend

```bash
cd frontend

# نسخ ملف البيئة
cp .env.example .env

# تثبيت الحزم
npm install

# تشغيل بيئة التطوير
npm run dev
```

> التطبيق يعمل على: `http://localhost:5173`

### 4. بناء للإنتاج

```bash
cd frontend
npm run build
```

---

## 🔑 بيانات الدخول التجريبية

| الدور | البريد | كلمة المرور |
|-------|--------|-------------|
| مدير | admin@taskmanager.com | password |
| عميل 1 | client1@example.com | password |
| عميل 2 | client2@example.com | password |

---

## 📁 هيكل المشروع

```
task-manager/
├── backend/                  # Laravel 11 API
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   │   ├── Auth/          # تسجيل الدخول
│   │   │   │   ├── Admin/         # لوحة الأدمن
│   │   │   │   └── Client/        # لوحة العميل
│   │   │   └── Middleware/        # Admin / Client
│   │   ├── Models/                # User, Task, Invoice...
│   │   └── Notifications/         # TaskCompleted, BudgetAlert...
│   ├── database/
│   │   ├── migrations/            # 13 migration
│   │   └── seeders/               # بيانات تجريبية
│   └── routes/api.php             # كل API endpoints
│
└── frontend/                 # Vue 3 + Vite SPA
    ├── src/
    │   ├── api/index.js           # Axios + كل API calls
    │   ├── stores/                # Pinia (auth, tasks, timer...)
    │   ├── router/index.js        # Vue Router + Guards
    │   ├── layouts/               # AdminLayout / ClientLayout
    │   ├── views/
    │   │   ├── auth/Login.vue
    │   │   ├── admin/             # Dashboard, Tasks, Kanban...
    │   │   └── client/            # Client portal views
    │   └── components/ui/         # Modal, StatCard, Forms...
    └── public/
        ├── manifest.json          # PWA manifest
        └── sw.js                  # Service Worker
```

---

## 🗄️ جداول قاعدة البيانات

| الجدول | الوصف |
|--------|--------|
| `users` | المستخدمون (admin / client) |
| `clients` | بيانات العملاء + حد الميزانية |
| `projects` | مشاريع كل عميل |
| `tasks` | المهام مع الحالة والأولوية |
| `time_logs` | سجل الوقت لكل مهمة |
| `invoices` | الفواتير |
| `invoice_items` | بنود الفاتورة |
| `daily_logs` | اليوميات |
| `notes` | الملاحظات السريعة |
| `note_task` | ربط الملاحظات بالمهام |
| `comments` | تعليقات على المهام (polymorphic) |
| `attachments` | مرفقات المهام (polymorphic) |
| `notifications` | إشعارات قاعدة البيانات |

---

## 🔌 API Endpoints الرئيسية

```
POST   /api/login
POST   /api/logout
GET    /api/me

# Admin
GET    /api/admin/dashboard
GET    /api/admin/tasks
POST   /api/admin/tasks
GET    /api/admin/tasks/{id}
POST   /api/admin/timer/start
POST   /api/admin/timer/stop
GET    /api/admin/invoices
POST   /api/admin/invoices
GET    /api/admin/daily-journal
GET    /api/admin/notes
GET    /api/admin/dashboard/hourly-chart

# Client
GET    /api/client/tasks
PATCH  /api/client/tasks/{id}/priority
POST   /api/client/tasks/{id}/comments
GET    /api/client/invoices
```

---

## 📱 دعم PWA

- ✅ تثبيت على الهاتف (Add to Home Screen)
- ✅ دعم offline للصفحات المخزنة مؤقتاً
- ✅ استقبال إشعارات Push
- ✅ Service Worker مع Cache Strategy

---

## 🔧 المتغيرات البيئية المهمة

### Backend (.env)
```env
APP_URL=http://localhost:8000
DB_DATABASE=task_manager
FIREBASE_SERVER_KEY=your_key    # للإشعارات
PUSHER_APP_ID=your_id           # للتحديثات الفورية
```

### Frontend (.env)
```env
VITE_API_URL=http://localhost:8000/api
```

---

## 👨‍💻 التقنيات المستخدمة

**Backend:** Laravel 11 · Sanctum · MySQL · Queues  
**Frontend:** Vue 3 · Vite · Pinia · Vue Router · TailwindCSS · Chart.js · Axios  
**PWA:** Service Worker · Web Push · Manifest  
