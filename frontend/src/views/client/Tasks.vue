<template>
  <div class="space-y-4">

    <!-- Header -->
    <div class="flex items-center justify-between">
      <h2 class="text-xl font-bold text-slate-800 dark:text-white">مهامي</h2>
      <button @click="showForm = true"
              class="flex items-center gap-1.5 px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700
                     text-white text-sm font-medium transition-colors active:scale-95 shadow-sm">
        <span class="text-base leading-none">+</span>
        <span>مهمة جديدة</span>
      </button>
    </div>

    <!-- Filter Tabs -->
    <div class="flex gap-2 overflow-x-auto pb-1 no-scrollbar">
      <button v-for="tab in tabs" :key="tab.key" @click="activeTab = tab.key"
              :class="['flex-shrink-0 px-4 py-2 rounded-xl text-sm font-medium transition-colors',
                       activeTab === tab.key ? 'bg-primary-600 text-white' : 'bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300']">
        {{ tab.label }}
        <span v-if="counts[tab.key]" class="mr-1.5 bg-white/30 rounded-full px-1.5 text-xs">{{ counts[tab.key] }}</span>
      </button>
    </div>

    <!-- Task List -->
    <div class="space-y-3">
      <div v-for="task in filteredTasks" :key="task.id"
           @click="$router.push(`/client/tasks/${task.id}`)"
           class="card cursor-pointer hover:shadow-md transition-all active:scale-[0.98]">
        <div class="flex items-start gap-3">
          <!-- Status indicator -->
          <div :class="['w-2.5 h-2.5 rounded-full mt-1.5 flex-shrink-0', statusDot(task.status)]"></div>

          <div class="flex-1 min-w-0">
            <p :class="['font-medium text-slate-800 dark:text-white', task.status === 'done' && 'line-through text-slate-400']">
              {{ task.title }}
            </p>
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1.5 text-xs">
              <span v-if="task.project" :style="{ color: task.project.color }" class="font-medium">
                {{ task.project.name }}
              </span>
              <span v-if="task.due_date" class="text-slate-400 flex items-center gap-0.5">
                📅 {{ formatDate(task.due_date) }}
              </span>
              <span v-if="task._isNew"
                    class="text-xs bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700
                           dark:text-emerald-400 px-1.5 py-0.5 rounded-full font-medium">
                جديد ✨
              </span>
            </div>
          </div>

          <div class="flex flex-col items-end gap-1.5 flex-shrink-0">
            <span :class="priorityBadge(task.priority)">{{ priorityLabel(task.priority) }}</span>
            <!-- Raise priority button -->
            <button v-if="task.priority !== 'high' && task.status !== 'done'"
                    @click.stop="raisePriority(task)"
                    class="text-xs text-amber-600 hover:text-amber-700 font-medium">
              ↑ رفع
            </button>
          </div>
        </div>
      </div>

      <div v-if="filteredTasks.length === 0 && !loading" class="text-center py-12 text-slate-400">
        <span class="text-4xl block mb-2">{{ activeTab === 'done' ? '🎉' : '📭' }}</span>
        <p class="text-sm">{{ activeTab === 'done' ? 'لا توجد مهام منجزة بعد' : 'لا توجد مهام في هذا القسم' }}</p>
        <button v-if="activeTab === 'all' || activeTab === 'todo'"
                @click="showForm = true"
                class="mt-4 px-5 py-2.5 rounded-xl bg-primary-600 text-white text-sm font-medium hover:bg-primary-700 transition-colors">
          + أضف أول مهمة
        </button>
      </div>

      <!-- Loading Skeletons -->
      <div v-if="loading" class="space-y-3">
        <div v-for="i in 4" :key="i" class="card animate-pulse">
          <div class="flex gap-3">
            <div class="w-2.5 h-2.5 rounded-full bg-slate-200 mt-1.5"></div>
            <div class="flex-1 space-y-2">
              <div class="h-4 bg-slate-200 dark:bg-slate-700 rounded w-3/4"></div>
              <div class="h-3 bg-slate-100 dark:bg-slate-600 rounded w-1/2"></div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Client Task Form Modal -->
    <ClientTaskForm v-model="showForm" @created="onTaskCreated" />
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { clientTaskApi } from '@/api'
import ClientTaskForm from '@/components/tasks/ClientTaskForm.vue'
import dayjs from 'dayjs'

const tasks     = ref([])
const loading   = ref(false)
const activeTab = ref('all')
const showForm  = ref(false)

const tabs = [
  { key: 'all',        label: 'الكل' },
  { key: 'in_progress',label: 'جاري' },
  { key: 'todo',       label: 'للتنفيذ' },
  { key: 'high',       label: '🔴 عالية' },
  { key: 'done',       label: 'منجزة' },
]

const counts = computed(() => ({
  all:        tasks.value.length,
  in_progress:tasks.value.filter(t => t.status === 'in_progress').length,
  todo:       tasks.value.filter(t => t.status === 'todo').length,
  high:       tasks.value.filter(t => t.priority === 'high' && t.status !== 'done').length,
  done:       tasks.value.filter(t => t.status === 'done').length,
}))

const filteredTasks = computed(() => {
  if (activeTab.value === 'all')  return tasks.value
  if (activeTab.value === 'high') return tasks.value.filter(t => t.priority === 'high' && t.status !== 'done')
  return tasks.value.filter(t => t.status === activeTab.value)
})

function formatDate(d)   { return dayjs(d).format('DD/MM/YYYY') }
function priorityLabel(p){ return { low: 'منخفض', medium: 'متوسط', high: 'عالي' }[p] || p }
function priorityBadge(p){ return { low: 'badge-low', medium: 'badge-medium', high: 'badge-high' }[p] || '' }
function statusDot(s)    { return { todo: 'bg-slate-400', in_progress: 'bg-blue-500', done: 'bg-emerald-500' }[s] || 'bg-slate-400' }

async function raisePriority(task) {
  const next = { low: 'medium', medium: 'high' }
  const np = next[task.priority]
  if (!np) return
  await clientTaskApi.updatePriority(task.id, np)
  task.priority = np
}

function onTaskCreated(task) {
  // Prepend new task with a "new" flag that fades after 3s
  task._isNew = true
  tasks.value.unshift(task)
  activeTab.value = 'all'
  setTimeout(() => {
    const t = tasks.value.find(t => t.id === task.id)
    if (t) t._isNew = false
  }, 3000)
}

onMounted(async () => {
  loading.value = true
  try {
    const { data } = await clientTaskApi.list({ per_page: 100 })
    tasks.value = data.data || data
  } finally { loading.value = false }
})
</script>
