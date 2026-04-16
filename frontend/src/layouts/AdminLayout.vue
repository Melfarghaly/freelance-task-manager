<template>
  <div class="min-h-screen bg-slate-50 dark:bg-slate-900 flex">
    <!-- Sidebar (Desktop) -->
    <aside :class="['hidden lg:flex flex-col w-64 bg-white dark:bg-slate-800 border-l border-slate-200 dark:border-slate-700 fixed h-full z-20 transition-transform']">
      <SidebarContent />
    </aside>

    <!-- Mobile Overlay -->
    <div v-if="mobileSidebar" @click="mobileSidebar = false"
         class="fixed inset-0 bg-black/50 z-30 lg:hidden" />

    <!-- Mobile Sidebar -->
    <aside :class="['lg:hidden flex flex-col w-64 bg-white dark:bg-slate-800 border-l border-slate-200 dark:border-slate-700 fixed h-full z-40 transition-transform duration-300',
                    mobileSidebar ? 'translate-x-0' : 'translate-x-full']">
      <SidebarContent @close="mobileSidebar = false" />
    </aside>

    <!-- Main Content -->
    <div class="flex-1 lg:mr-64 flex flex-col min-h-screen">
      <!-- Top Bar -->
      <header class="bg-white dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700 sticky top-0 z-10">
        <div class="flex items-center justify-between px-4 h-16">
          <div class="flex items-center gap-3">
            <button @click="mobileSidebar = true" class="lg:hidden p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-700">
              <span class="text-xl">☰</span>
            </button>
            <h1 class="font-bold text-slate-800 dark:text-white text-lg">{{ pageTitle }}</h1>
          </div>

          <div class="flex items-center gap-3">
            <!-- Active Timer -->
            <div v-if="timer.isRunning" class="flex items-center gap-2 bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 px-3 py-1.5 rounded-xl text-sm font-mono">
              <span class="w-2 h-2 bg-emerald-500 rounded-full animate-pulse"></span>
              {{ timer.formattedTime }}
              <button @click="stopTimer" class="text-red-500 hover:text-red-700 mr-1">■</button>
            </div>

            <!-- Theme Toggle -->
            <button @click="themeStore.toggle()" class="p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-700 text-xl">
              {{ themeStore.isDark ? '☀️' : '🌙' }}
            </button>

            <!-- Notifications -->
            <button @click="showNotifs = !showNotifs" class="relative p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-700">
              <span class="text-xl">🔔</span>
              <span v-if="notifStore.unreadCount > 0"
                    class="absolute top-1 right-1 w-4 h-4 bg-red-500 text-white text-xs rounded-full flex items-center justify-center">
                {{ notifStore.unreadCount }}
              </span>
            </button>

            <!-- User Menu -->
            <div class="relative">
              <button @click="showUserMenu = !showUserMenu" class="flex items-center gap-2 hover:bg-slate-100 dark:hover:bg-slate-700 p-2 rounded-xl">
                <div class="w-8 h-8 bg-primary-100 rounded-full flex items-center justify-center text-primary-700 font-medium text-sm">
                  {{ auth.user?.name?.[0] }}
                </div>
                <span class="hidden md:block text-sm font-medium text-slate-700 dark:text-slate-300">{{ auth.user?.name }}</span>
              </button>
              <div v-if="showUserMenu" class="absolute left-0 top-12 w-48 bg-white dark:bg-slate-800 rounded-2xl shadow-lg border border-slate-200 dark:border-slate-700 py-2 z-50">
                <router-link to="/settings" class="flex items-center gap-2 px-4 py-2.5 text-sm text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700">
                  ⚙️ الإعدادات
                </router-link>
                <button @click="handleLogout" class="w-full text-right flex items-center gap-2 px-4 py-2.5 text-sm text-red-600 hover:bg-red-50">
                  🚪 تسجيل الخروج
                </button>
              </div>
            </div>
          </div>
        </div>
      </header>

      <!-- Notifications Panel -->
      <div v-if="showNotifs" class="absolute top-16 left-4 w-80 bg-white dark:bg-slate-800 rounded-2xl shadow-lg border border-slate-200 dark:border-slate-700 z-50 max-h-96 overflow-y-auto">
        <div class="flex items-center justify-between p-4 border-b border-slate-200 dark:border-slate-700">
          <h3 class="font-semibold text-sm">الإشعارات</h3>
          <button @click="notifStore.markAllRead(); showNotifs = false" class="text-xs text-primary-600">قراءة الكل</button>
        </div>
        <div v-if="notifStore.notifications.length === 0" class="p-8 text-center text-slate-400 text-sm">لا توجد إشعارات</div>
        <div v-for="n in notifStore.notifications" :key="n.id"
             @click="notifStore.markRead(n.id)"
             :class="['flex gap-3 p-4 hover:bg-slate-50 dark:hover:bg-slate-700 cursor-pointer border-b border-slate-100 dark:border-slate-700', !n.read_at && 'bg-primary-50 dark:bg-primary-900/20']">
          <span class="text-xl mt-0.5">{{ getNotifIcon(n.data.type) }}</span>
          <div>
            <p class="font-medium text-sm">{{ n.data.title }}</p>
            <p class="text-xs text-slate-500 mt-0.5">{{ n.data.message }}</p>
          </div>
        </div>
      </div>

      <!-- Page Content -->
      <main class="flex-1 p-4 lg:p-6">
        <router-view />
      </main>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useTimerStore } from '@/stores/timer'
import { useThemeStore } from '@/stores/theme'
import { useNotificationsStore } from '@/stores/notifications'
import SidebarContent from '@/components/ui/SidebarContent.vue'

const route      = useRoute()
const router     = useRouter()
const auth       = useAuthStore()
const timer      = useTimerStore()
const themeStore = useThemeStore()
const notifStore = useNotificationsStore()

const mobileSidebar = ref(false)
const showNotifs    = ref(false)
const showUserMenu  = ref(false)

const pageTitles = {
  dashboard: 'لوحة التحكم', tasks: 'المهام', clients: 'العملاء',
  projects: 'المشاريع', invoices: 'الفواتير', analytics: 'الإحصائيات',
  daily: 'اليوميات', notes: 'الملاحظات', settings: 'الإعدادات',
  'task-detail': 'تفاصيل المهمة', 'invoice-detail': 'تفاصيل الفاتورة',
}
const pageTitle = computed(() => pageTitles[route.name] || 'مدير المهام')

function getNotifIcon(type) {
  const icons = {
    task_completed:       '✅',
    new_comment:          '💬',
    budget_alert:         '⚠️',
    task_created_by_client: '📝',
    client_comment_added: '💬',
    admin_status_changed: '🔄',
  }
  return icons[type] || '🔔'
}

async function stopTimer() {
  await timer.stop()
}

async function handleLogout() {
  notifStore.disconnect()
  await auth.logout()
  router.push('/login')
}

onMounted(() => {
  notifStore.fetch()
  // Connect real-time Pusher channel for this admin user
  const token = localStorage.getItem('auth_token')
  if (auth.user?.id && token) {
    notifStore.connect(auth.user.id, token)
  }
  // Request browser notification permission
  if ('Notification' in window && Notification.permission === 'default') {
    Notification.requestPermission()
  }
})

onBeforeUnmount(() => {
  notifStore.disconnect()
})
</script>
