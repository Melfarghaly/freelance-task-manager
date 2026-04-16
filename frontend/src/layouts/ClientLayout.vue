<template>
  <div class="min-h-screen bg-slate-50 dark:bg-slate-900">
    <!-- Top Header -->
    <header class="bg-white dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700 sticky top-0 z-20">
      <div class="flex items-center justify-between px-4 h-16 max-w-2xl mx-auto">
        <div class="flex items-center gap-3">
          <div class="w-8 h-8 bg-primary-600 rounded-lg flex items-center justify-center text-white text-sm font-bold">✅</div>
          <h1 class="font-bold text-slate-800 dark:text-white">مدير المهام</h1>
        </div>
        <div class="flex items-center gap-2">
          <!-- Notifications -->
          <button @click="showNotifs = !showNotifs" class="relative p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-700">
            <span class="text-xl">🔔</span>
            <span v-if="notifStore.unreadCount > 0"
                  class="absolute top-1 right-1 w-4 h-4 bg-red-500 text-white text-xs rounded-full flex items-center justify-center leading-none">
              {{ notifStore.unreadCount }}
            </span>
          </button>
          <button @click="themeStore.toggle()" class="p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-700 text-xl">
            {{ themeStore.isDark ? '☀️' : '🌙' }}
          </button>
          <button @click="handleLogout" class="p-2 rounded-xl hover:bg-red-50 text-slate-500 hover:text-red-500">
            🚪
          </button>
        </div>
      </div>
    </header>

    <!-- Notifications Dropdown -->
    <div v-if="showNotifs" class="absolute top-16 left-2 right-2 sm:left-auto sm:right-4 sm:w-80 bg-white dark:bg-slate-800 rounded-2xl shadow-lg border border-slate-200 dark:border-slate-700 z-50 max-h-80 overflow-y-auto">
      <div class="flex items-center justify-between p-4 border-b border-slate-200 dark:border-slate-700 sticky top-0 bg-white dark:bg-slate-800">
        <h3 class="font-semibold text-sm">الإشعارات</h3>
        <button @click="notifStore.markAllRead(); showNotifs = false" class="text-xs text-primary-600">قراءة الكل</button>
      </div>
      <div v-if="notifStore.notifications.length === 0" class="p-8 text-center text-slate-400 text-sm">لا توجد إشعارات</div>
      <div v-for="n in notifStore.notifications" :key="n.id"
           @click="notifStore.markRead(n.id)"
           :class="['flex gap-3 p-4 cursor-pointer border-b border-slate-100 dark:border-slate-700 last:border-0', !n.read_at && 'bg-primary-50 dark:bg-primary-900/20']">
        <span class="text-xl mt-0.5">{{ getIcon(n.data?.type) }}</span>
        <div>
          <p class="font-medium text-sm">{{ n.data?.title }}</p>
          <p class="text-xs text-slate-500 mt-0.5">{{ n.data?.message }}</p>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <main class="max-w-2xl mx-auto p-4 pb-24">
      <router-view />
    </main>

    <!-- Bottom Navigation (Mobile) -->
    <nav class="fixed bottom-0 inset-x-0 bg-white dark:bg-slate-800 border-t border-slate-200 dark:border-slate-700 z-20">
      <div class="flex max-w-2xl mx-auto">
        <router-link v-for="item in navItems" :key="item.to" :to="item.to"
                     :class="['flex-1 flex flex-col items-center py-3 gap-0.5 text-xs transition-colors',
                              $route.name === item.name ? 'text-primary-600' : 'text-slate-400 hover:text-slate-600']">
          <span class="text-xl leading-none">{{ item.icon }}</span>
          <span class="font-medium">{{ item.label }}</span>
        </router-link>
      </div>
    </nav>
  </div>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useThemeStore } from '@/stores/theme'
import { useNotificationsStore } from '@/stores/notifications'

const router     = useRouter()
const auth       = useAuthStore()
const themeStore = useThemeStore()
const notifStore = useNotificationsStore()
const showNotifs = ref(false)

const navItems = [
  { to: '/client',          name: 'client-dashboard', icon: '📊', label: 'الرئيسية' },
  { to: '/client/tasks',    name: 'client-tasks',      icon: '✅', label: 'المهام' },
  { to: '/client/invoices', name: 'client-invoices',   icon: '🧾', label: 'الفواتير' },
]

function getIcon(type) {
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

async function handleLogout() {
  notifStore.disconnect()
  await auth.logout()
  router.push('/login')
}

onMounted(() => {
  notifStore.fetch()
  // Connect real-time Pusher channel for this client user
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
