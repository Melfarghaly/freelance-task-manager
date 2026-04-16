<template>
  <div v-if="client" class="space-y-4">
    <!-- Stats -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
      <div class="bg-slate-50 dark:bg-slate-700 rounded-xl p-3 text-center">
        <p class="text-xl font-bold text-slate-800 dark:text-white">{{ stats?.total_hours || 0 }}</p>
        <p class="text-xs text-slate-400">ساعات</p>
      </div>
      <div class="bg-slate-50 dark:bg-slate-700 rounded-xl p-3 text-center">
        <p class="text-xl font-bold text-emerald-600">${{ stats?.total_earnings || 0 }}</p>
        <p class="text-xs text-slate-400">مدفوع</p>
      </div>
      <div class="bg-slate-50 dark:bg-slate-700 rounded-xl p-3 text-center">
        <p class="text-xl font-bold text-amber-600">${{ stats?.pending_amount || 0 }}</p>
        <p class="text-xs text-slate-400">معلق</p>
      </div>
      <div class="bg-slate-50 dark:bg-slate-700 rounded-xl p-3 text-center">
        <p class="text-xl font-bold text-slate-800 dark:text-white">{{ stats?.tasks_done }}/{{ stats?.tasks_total }}</p>
        <p class="text-xs text-slate-400">مهام منجزة</p>
      </div>
    </div>

    <!-- Projects -->
    <div>
      <h4 class="font-semibold text-sm mb-2 text-slate-700 dark:text-slate-300">المشاريع</h4>
      <div class="space-y-2">
        <div v-for="p in client.projects" :key="p.id"
             class="flex items-center gap-3 p-3 bg-slate-50 dark:bg-slate-700 rounded-xl">
          <span class="w-3 h-3 rounded-full flex-shrink-0" :style="{ backgroundColor: p.color }"></span>
          <span class="text-sm font-medium flex-1">{{ p.name }}</span>
          <span :class="statusBadge(p.status)" class="text-xs px-2 py-0.5 rounded-full">{{ statusLabel(p.status) }}</span>
        </div>
        <p v-if="!client.projects?.length" class="text-sm text-slate-400 text-center py-2">لا توجد مشاريع</p>
      </div>
    </div>

    <!-- Recent Invoices -->
    <div v-if="client.invoices?.length">
      <h4 class="font-semibold text-sm mb-2 text-slate-700 dark:text-slate-300">آخر الفواتير</h4>
      <div class="space-y-2">
        <div v-for="inv in client.invoices" :key="inv.id"
             class="flex items-center justify-between p-3 bg-slate-50 dark:bg-slate-700 rounded-xl text-sm">
          <span class="font-mono text-slate-600 dark:text-slate-400">{{ inv.invoice_number }}</span>
          <span class="font-semibold">${{ inv.total }}</span>
          <span :class="invBadge(inv.status)">{{ invLabel(inv.status) }}</span>
        </div>
      </div>
    </div>

    <div class="flex gap-3">
      <router-link :to="`/tasks?client_id=${clientId}`" class="btn-primary flex-1 text-center text-sm">عرض المهام</router-link>
      <router-link :to="`/invoices?client_id=${clientId}`" class="btn-secondary flex-1 text-center text-sm">الفواتير</router-link>
    </div>
  </div>
  <div v-else class="flex justify-center py-8">
    <div class="w-6 h-6 border-3 border-primary-600 border-t-transparent rounded-full animate-spin"></div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { clientApi } from '@/api'

const props  = defineProps({ clientId: Number })
const client = ref(null)
const stats  = ref(null)

function statusBadge(s) { return { active: 'bg-emerald-100 text-emerald-700', paused: 'bg-amber-100 text-amber-700', completed: 'bg-slate-100 text-slate-600' }[s] || '' }
function statusLabel(s) { return { active: 'نشط', paused: 'متوقف', completed: 'مكتمل', cancelled: 'ملغى' }[s] || s }
function invBadge(s) { return { draft: 'text-slate-500', sent: 'text-amber-600', paid: 'text-emerald-600' }[s] || '' }
function invLabel(s) { return { draft: 'مسودة', sent: 'مرسلة', paid: 'مدفوعة' }[s] || s }

onMounted(async () => {
  const [clientRes, statsRes] = await Promise.all([
    clientApi.show(props.clientId),
    clientApi.stats(props.clientId),
  ])
  client.value = clientRes.data
  stats.value  = statsRes.data
})
</script>
