<template>
  <div class="space-y-6">
    <!-- Stats Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
      <StatCard icon="⏱️" label="ساعات اليوم" :value="stats?.today_hours + ' س'" color="blue" :loading="loading" />
      <StatCard icon="💰" label="أرباح اليوم" :value="formatCurrency(stats?.today_earnings)" color="emerald" :loading="loading" />
      <StatCard icon="📅" label="ساعات الأسبوع" :value="stats?.week_hours + ' س'" color="purple" :loading="loading" />
      <StatCard icon="📊" label="أرباح الشهر" :value="formatCurrency(stats?.month_earnings)" color="amber" :loading="loading" />
    </div>

    <!-- Budget Alerts -->
    <div v-if="stats?.budget_alerts?.length > 0" class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-700 rounded-2xl p-4">
      <div class="flex items-center gap-2 mb-3">
        <span>⚠️</span>
        <h3 class="font-semibold text-amber-800 dark:text-amber-400">تنبيهات الميزانية</h3>
      </div>
      <div v-for="client in stats.budget_alerts" :key="client.id" class="flex items-center justify-between py-2 border-b border-amber-200/50 last:border-0">
        <span class="text-sm text-amber-700 dark:text-amber-300">{{ client.name }}</span>
        <span class="text-sm font-medium text-amber-800 dark:text-amber-400">
          {{ formatCurrency(client.unpaid_total) }} / {{ formatCurrency(client.budget_limit) }}
        </span>
      </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <!-- Hours Chart -->
      <div class="card">
        <div class="flex items-center justify-between mb-4">
          <h3 class="font-semibold text-slate-800 dark:text-white">الساعات اليومية</h3>
          <div class="flex gap-2">
            <button v-for="d in [7, 14, 30]" :key="d" @click="loadChart(d)"
                    :class="['text-xs px-2.5 py-1 rounded-lg', chartDays === d ? 'bg-primary-600 text-white' : 'bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300']">
              {{ d }} يوم
            </button>
          </div>
        </div>
        <canvas ref="chartCanvas" class="max-h-56"></canvas>
      </div>

      <!-- Task Stats Donut -->
      <div class="card">
        <h3 class="font-semibold text-slate-800 dark:text-white mb-4">حالة المهام</h3>
        <div class="flex items-center justify-center gap-8">
          <canvas ref="donutCanvas" width="140" height="140"></canvas>
          <div class="space-y-2">
            <div class="flex items-center gap-2 text-sm">
              <span class="w-3 h-3 rounded-full bg-slate-400 flex-shrink-0"></span>
              <span class="text-slate-600 dark:text-slate-400">للتنفيذ</span>
              <span class="font-semibold mr-auto">{{ stats?.task_stats?.todo || 0 }}</span>
            </div>
            <div class="flex items-center gap-2 text-sm">
              <span class="w-3 h-3 rounded-full bg-blue-500 flex-shrink-0"></span>
              <span class="text-slate-600 dark:text-slate-400">جاري</span>
              <span class="font-semibold mr-auto">{{ stats?.task_stats?.in_progress || 0 }}</span>
            </div>
            <div class="flex items-center gap-2 text-sm">
              <span class="w-3 h-3 rounded-full bg-emerald-500 flex-shrink-0"></span>
              <span class="text-slate-600 dark:text-slate-400">منجز</span>
              <span class="font-semibold mr-auto">{{ stats?.task_stats?.done || 0 }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <!-- Recent Tasks -->
      <div class="card">
        <div class="flex items-center justify-between mb-4">
          <h3 class="font-semibold text-slate-800 dark:text-white">آخر المهام</h3>
          <router-link to="/tasks" class="text-primary-600 text-sm hover:underline">عرض الكل</router-link>
        </div>
        <div class="space-y-3">
          <div v-for="task in stats?.recent_tasks" :key="task.id"
               @click="$router.push(`/tasks/${task.id}`)"
               class="flex items-center gap-3 p-3 bg-slate-50 dark:bg-slate-700 rounded-xl cursor-pointer hover:bg-slate-100 dark:hover:bg-slate-600 transition-colors">
            <span :class="statusBadgeClass(task.status)" class="w-2 h-2 rounded-full flex-shrink-0"></span>
            <div class="min-w-0 flex-1">
              <p class="font-medium text-sm text-slate-800 dark:text-white truncate">{{ task.title }}</p>
              <p class="text-xs text-slate-500">{{ task.project?.name }}</p>
            </div>
            <span :class="priorityClass(task.priority)" class="text-xs px-2 py-0.5 rounded-full flex-shrink-0">
              {{ priorityLabel(task.priority) }}
            </span>
          </div>
        </div>
      </div>

      <!-- Pending Invoices -->
      <div class="card">
        <div class="flex items-center justify-between mb-4">
          <h3 class="font-semibold text-slate-800 dark:text-white">فواتير معلقة</h3>
          <router-link to="/invoices" class="text-primary-600 text-sm hover:underline">عرض الكل</router-link>
        </div>
        <div class="space-y-3">
          <div v-for="inv in stats?.pending_invoices" :key="inv.id"
               @click="$router.push(`/invoices/${inv.id}`)"
               class="flex items-center gap-3 p-3 bg-slate-50 dark:bg-slate-700 rounded-xl cursor-pointer hover:bg-slate-100 dark:hover:bg-slate-600 transition-colors">
            <div class="w-8 h-8 rounded-xl flex items-center justify-center" :style="{ backgroundColor: inv.client?.color + '20' }">
              <span class="text-sm">🧾</span>
            </div>
            <div class="min-w-0 flex-1">
              <p class="font-medium text-sm text-slate-800 dark:text-white">{{ inv.invoice_number }}</p>
              <p class="text-xs text-slate-500">{{ inv.client?.name }}</p>
            </div>
            <div class="text-left">
              <p class="font-semibold text-sm text-slate-800 dark:text-white">{{ formatCurrency(inv.total) }}</p>
              <span :class="inv.status === 'sent' ? 'text-amber-500' : 'text-slate-400'" class="text-xs">
                {{ inv.status === 'sent' ? 'مرسلة' : 'مسودة' }}
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, nextTick } from 'vue'
import { dashboardApi } from '@/api'
import StatCard from '@/components/ui/StatCard.vue'
import Chart from 'chart.js/auto'

const stats     = ref(null)
const loading   = ref(true)
const chartDays = ref(7)
const chartCanvas = ref(null)
const donutCanvas = ref(null)
let barChart = null, donutChart = null

function formatCurrency(v) {
  return (v || 0).toLocaleString('ar-EG', { style: 'currency', currency: 'USD', minimumFractionDigits: 0 })
}

function statusBadgeClass(s) {
  return { todo: 'bg-slate-400', in_progress: 'bg-blue-500', done: 'bg-emerald-500' }[s] || 'bg-slate-400'
}
function priorityClass(p) {
  return { low: 'bg-slate-100 text-slate-600', medium: 'bg-amber-100 text-amber-700', high: 'bg-red-100 text-red-700' }[p] || ''
}
function priorityLabel(p) {
  return { low: 'منخفض', medium: 'متوسط', high: 'عالي' }[p] || p
}

async function loadChart(days = 7) {
  chartDays.value = days
  const { data } = await dashboardApi.hourlyChart(days)

  await nextTick()
  if (barChart) barChart.destroy()

  barChart = new Chart(chartCanvas.value, {
    type: 'bar',
    data: {
      labels: data.map(d => d.date.slice(5)),
      datasets: [
        { label: 'الساعات', data: data.map(d => d.hours), backgroundColor: '#3b82f620', borderColor: '#3b82f6', borderWidth: 2, borderRadius: 8, yAxisID: 'y' },
        { label: 'الأرباح', data: data.map(d => d.earnings), type: 'line', borderColor: '#10b981', backgroundColor: '#10b98120', fill: true, tension: 0.4, yAxisID: 'y1' },
      ],
    },
    options: {
      responsive: true, maintainAspectRatio: true,
      plugins: { legend: { display: false } },
      scales: {
        x: { grid: { display: false } },
        y: { position: 'right', grid: { color: '#f1f5f9' } },
        y1: { position: 'left', grid: { display: false } },
      },
    },
  })
}

async function loadDonut() {
  const todo       = stats.value?.task_stats?.todo || 0
  const in_progress = stats.value?.task_stats?.in_progress || 0
  const done       = stats.value?.task_stats?.done || 0

  await nextTick()
  if (donutChart) donutChart.destroy()

  donutChart = new Chart(donutCanvas.value, {
    type: 'doughnut',
    data: {
      datasets: [{
        data: [todo, in_progress, done],
        backgroundColor: ['#94a3b8', '#3b82f6', '#10b981'],
        borderWidth: 0,
      }],
    },
    options: {
      responsive: false, cutout: '75%',
      plugins: { legend: { display: false }, tooltip: { enabled: false } },
    },
  })
}

onMounted(async () => {
  try {
    const { data } = await dashboardApi.index()
    stats.value = data
  } finally {
    loading.value = false
  }
  await loadChart(7)
  await loadDonut()
})
</script>
