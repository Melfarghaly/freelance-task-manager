<template>
  <div class="flex flex-col h-full">
    <!-- Logo -->
    <div class="flex items-center gap-3 p-5 border-b border-slate-200 dark:border-slate-700">
      <div class="w-9 h-9 bg-primary-600 rounded-xl flex items-center justify-center text-white text-lg">✅</div>
      <div>
        <p class="font-bold text-slate-800 dark:text-white text-sm">مدير المهام</p>
        <p class="text-xs text-slate-400">Freelance Manager</p>
      </div>
      <button v-if="$attrs.onClose" @click="$emit('close')" class="mr-auto p-1 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg text-slate-500">✕</button>
    </div>

    <!-- Nav -->
    <nav class="flex-1 overflow-y-auto p-3 space-y-1">
      <router-link v-for="item in navItems" :key="item.to" :to="item.to"
                   :class="['sidebar-link', route.name === item.name && 'active']"
                   @click="$emit('close')">
        <span class="text-lg w-6 text-center">{{ item.icon }}</span>
        <span>{{ item.label }}</span>
        <span v-if="item.badge" class="mr-auto badge bg-red-100 text-red-600">{{ item.badge }}</span>
      </router-link>
    </nav>

    <!-- User info -->
    <div class="p-4 border-t border-slate-200 dark:border-slate-700">
      <div class="flex items-center gap-3">
        <div class="w-8 h-8 bg-primary-100 rounded-full flex items-center justify-center text-primary-700 font-medium text-sm flex-shrink-0">
          {{ auth.user?.name?.[0] }}
        </div>
        <div class="min-w-0">
          <p class="font-medium text-sm text-slate-700 dark:text-slate-300 truncate">{{ auth.user?.name }}</p>
          <p class="text-xs text-slate-400 truncate">{{ auth.user?.email }}</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useNotificationsStore } from '@/stores/notifications'
import { computed } from 'vue'

defineEmits(['close'])
const route  = useRoute()
const auth   = useAuthStore()
const notifs = useNotificationsStore()

const navItems = [
  { to: '/',          name: 'dashboard', icon: '📊', label: 'لوحة التحكم' },
  { to: '/daily',     name: 'daily',     icon: '📓', label: 'اليوميات' },
  { to: '/tasks',     name: 'tasks',     icon: '✅', label: 'المهام' },
  { to: '/clients',   name: 'clients',   icon: '👥', label: 'العملاء' },
  { to: '/projects',  name: 'projects',  icon: '🗂️', label: 'المشاريع' },
  { to: '/invoices',  name: 'invoices',  icon: '🧾', label: 'الفواتير' },
  { to: '/analytics', name: 'analytics', icon: '📈', label: 'الإحصائيات' },
  { to: '/notes',     name: 'notes',     icon: '📝', label: 'الملاحظات' },
  { to: '/settings',  name: 'settings',  icon: '⚙️', label: 'الإعدادات' },
]
</script>
