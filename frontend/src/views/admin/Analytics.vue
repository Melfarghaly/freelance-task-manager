<template>
  <div class="space-y-6">
    <!-- Period Selector -->
    <div class="flex gap-2 flex-wrap">
      <button v-for="p in periods" :key="p.days" @click="loadData(p.days)"
              :class="['btn-secondary text-sm', selectedDays === p.days && 'bg-primary-600 text-white hover:bg-primary-700']">
        {{ p.label }}
      </button>
    </div>

    <!-- Main Charts Row -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <!-- Hours Bar Chart -->
      <div class="card">
        <h3 class="font-semibold mb-4 text-slate-800 dark:text-white">⏱️ الساعات المسجلة</h3>
        <canvas ref="hoursChart" class="max-h-64"></canvas>
      </div>

      <!-- Earnings Line Chart -->
      <div class="card">
        <h3 class="font-semibold mb-4 text-slate-800 dark:text-white">💰 الأرباح اليومية</h3>
        <canvas ref="earningsChart" class="max-h-64"></canvas>
      </div>
    </div>

    <!-- Client Distribution -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <div class="card">
        <h3 class="font-semibold mb-4 text-slate-800 dark:text-white">👥 توزيع الأرباح حسب العميل</h3>
        <div class="flex items-center justify-center gap-6">
          <canvas ref="clientPie" width="180" height="180"></canvas>
          <div class="space-y-2 flex-1">
            <div v-for="(c, i) in clientData" :key="c.id" class="flex items-center justify-between text-sm">
              <div class="flex items-center gap-2">
                <span class="w-3 h-3 rounded-full" :style="{ backgroundColor: c.color || chartColors[i] }"></span>
                <span class="text-slate-600 dark:text-slate-400 truncate max-w-24">{{ c.name }}</span>
              </div>
              <span class="font-semibold">${{ c.total_paid }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Summary Cards -->
      <div class="space-y-3">
        <div class="card flex items-center gap-4">
          <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-xl flex items-center justify-center text-2xl">⏱️</div>
          <div>
            <p class="text-xs text-slate-400">إجمالي الساعات</p>
            <p class="text-2xl font-bold text-slate-800 dark:text-white">{{ totalHours }} س</p>
          </div>
        </div>
        <div class="card flex items-center gap-4">
          <div class="w-12 h-12 bg-emerald-100 dark:bg-emerald-900/30 rounded-xl flex items-center justify-center text-2xl">💰</div>
          <div>
            <p class="text-xs text-slate-400">إجمالي الأرباح</p>
            <p class="text-2xl font-bold text-slate-800 dark:text-white">${{ totalEarnings }}</p>
          </div>
        </div>
        <div class="card flex items-center gap-4">
          <div class="w-12 h-12 bg-amber-100 dark:bg-amber-900/30 rounded-xl flex items-center justify-center text-2xl">📊</div>
          <div>
            <p class="text-xs text-slate-400">متوسط سعر الساعة</p>
            <p class="text-2xl font-bold text-slate-800 dark:text-white">${{ avgRate }}/س</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, nextTick } from 'vue'
import { dashboardApi } from '@/api'
import Chart from 'chart.js/auto'

const hoursChart   = ref(null)
const earningsChart = ref(null)
const clientPie    = ref(null)
const selectedDays = ref(30)
const chartData    = ref([])
const clientData   = ref([])

const chartColors = ['#6366f1', '#8b5cf6', '#06b6d4', '#10b981', '#f59e0b', '#ef4444']

const periods = [
  { days: 7, label: 'أسبوع' },
  { days: 14, label: 'أسبوعان' },
  { days: 30, label: 'شهر' },
  { days: 90, label: '3 أشهر' },
]

let hoursChartInst = null, earningsChartInst = null, pieChartInst = null

const totalHours    = computed(() => chartData.value.reduce((s, d) => s + d.hours, 0).toFixed(1))
const totalEarnings = computed(() => chartData.value.reduce((s, d) => s + d.earnings, 0).toFixed(0))
const avgRate       = computed(() => totalHours.value > 0 ? (totalEarnings.value / totalHours.value).toFixed(0) : 0)

async function loadData(days = 30) {
  selectedDays.value = days
  const [chartRes, clientRes] = await Promise.all([
    dashboardApi.hourlyChart(days),
    dashboardApi.clientStats(),
  ])

  chartData.value  = chartRes.data
  clientData.value = clientRes.data

  await nextTick()
  renderCharts()
}

function renderCharts() {
  const labels = chartData.value.map(d => d.date.slice(5))
  const hours   = chartData.value.map(d => d.hours)
  const earnings = chartData.value.map(d => d.earnings)

  // Hours Chart
  if (hoursChartInst) hoursChartInst.destroy()
  hoursChartInst = new Chart(hoursChart.value, {
    type: 'bar',
    data: {
      labels,
      datasets: [{ label: 'ساعات', data: hours, backgroundColor: '#3b82f640', borderColor: '#3b82f6', borderWidth: 2, borderRadius: 6 }],
    },
    options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { display: false } }, scales: { x: { grid: { display: false } }, y: { grid: { color: '#f1f5f940' } } } },
  })

  // Earnings Line
  if (earningsChartInst) earningsChartInst.destroy()
  earningsChartInst = new Chart(earningsChart.value, {
    type: 'line',
    data: {
      labels,
      datasets: [{ label: 'أرباح', data: earnings, borderColor: '#10b981', backgroundColor: '#10b98120', fill: true, tension: 0.4, pointRadius: 3 }],
    },
    options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { display: false } }, scales: { x: { grid: { display: false } }, y: { grid: { color: '#f1f5f940' } } } },
  })

  // Client Pie
  if (pieChartInst) pieChartInst.destroy()
  if (clientData.value.length > 0) {
    pieChartInst = new Chart(clientPie.value, {
      type: 'doughnut',
      data: {
        labels: clientData.value.map(c => c.name),
        datasets: [{
          data: clientData.value.map(c => c.total_paid),
          backgroundColor: clientData.value.map((c, i) => c.color || chartColors[i % chartColors.length]),
          borderWidth: 0,
        }],
      },
      options: { responsive: false, cutout: '70%', plugins: { legend: { display: false } } },
    })
  }
}

onMounted(() => loadData(30))
</script>
