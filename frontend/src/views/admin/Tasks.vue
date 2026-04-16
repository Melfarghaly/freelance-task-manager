<template>
  <div class="space-y-4">
    <!-- Header + Filters -->
    <div class="card">
      <div class="flex flex-wrap gap-3 items-center justify-between mb-4">
        <div class="flex gap-2">
          <button v-for="v in views" :key="v.key" @click="viewMode = v.key"
                  :class="['flex items-center gap-1.5 px-3 py-2 rounded-xl text-sm font-medium transition-colors',
                           viewMode === v.key ? 'bg-primary-600 text-white' : 'bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300']">
            {{ v.icon }} {{ v.label }}
          </button>
        </div>
        <button @click="showCreate = true" class="btn-primary flex items-center gap-2">
          <span>+</span> مهمة جديدة
        </button>
      </div>

      <!-- Filters Row -->
      <div class="flex flex-wrap gap-3">
        <input v-model="filters.search" type="text" placeholder="🔍 بحث في المهام..." class="input flex-1 min-w-40" />
        <select v-model="filters.status" class="input w-36">
          <option value="">كل الحالات</option>
          <option value="todo">للتنفيذ</option>
          <option value="in_progress">جاري</option>
          <option value="done">منجز</option>
        </select>
        <select v-model="filters.priority" class="input w-36">
          <option value="">كل الأولويات</option>
          <option value="high">عالية</option>
          <option value="medium">متوسطة</option>
          <option value="low">منخفضة</option>
        </select>
      </div>
    </div>

    <!-- Loading -->
    <div v-if="loading" class="flex justify-center py-12">
      <div class="w-8 h-8 border-4 border-primary-600 border-t-transparent rounded-full animate-spin"></div>
    </div>

    <!-- LIST VIEW -->
    <div v-else-if="viewMode === 'list'" class="space-y-2">
      <div v-if="tasks.length === 0" class="card text-center py-12 text-slate-400">
        <p class="text-4xl mb-3">📭</p><p>لا توجد مهام</p>
      </div>
      <div v-for="task in tasks" :key="task.id"
           @click="$router.push(`/tasks/${task.id}`)"
           class="card flex items-center gap-4 cursor-pointer hover:shadow-md transition-shadow group">
        <button @click.stop="quickStatus(task)" :class="statusDot(task.status)"
                class="w-5 h-5 rounded-full border-2 flex-shrink-0 transition-colors"></button>
        <div class="min-w-0 flex-1">
          <p :class="['font-medium text-sm', task.status === 'done' && 'line-through text-slate-400']">{{ task.title }}</p>
          <div class="flex items-center gap-2 mt-1 text-xs text-slate-400">
            <span v-if="task.project" :style="{ color: task.project.color }">{{ task.project.name }}</span>
            <span v-if="task.due_date">· {{ formatDate(task.due_date) }}</span>
            <span v-if="task.total_minutes">· ⏱️ {{ formatMins(task.total_minutes) }}</span>
          </div>
        </div>
        <div class="flex items-center gap-2 flex-shrink-0">
          <span :class="priorityBadge(task.priority)">{{ priorityLabel(task.priority) }}</span>
          <span :class="statusBadge(task.status)">{{ statusLabel(task.status) }}</span>
        </div>
      </div>
    </div>

    <!-- KANBAN VIEW -->
    <div v-else-if="viewMode === 'kanban'" class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <div v-for="col in kanbanCols" :key="col.key"
           class="bg-slate-100 dark:bg-slate-700/50 rounded-2xl p-3">
        <div class="flex items-center justify-between mb-3">
          <div class="flex items-center gap-2">
            <span :class="col.dotClass" class="w-3 h-3 rounded-full"></span>
            <h3 class="font-semibold text-sm text-slate-700 dark:text-slate-300">{{ col.label }}</h3>
          </div>
          <span class="badge bg-white dark:bg-slate-600">{{ getColTasks(col.key).length }}</span>
        </div>
        <div class="space-y-2 min-h-20">
          <div v-for="task in getColTasks(col.key)" :key="task.id"
               @click="$router.push(`/tasks/${task.id}`)"
               class="bg-white dark:bg-slate-800 rounded-xl p-3 shadow-sm cursor-pointer hover:shadow-md transition-shadow">
            <div class="flex items-start justify-between gap-2 mb-2">
              <p class="font-medium text-sm text-slate-800 dark:text-white leading-tight">{{ task.title }}</p>
              <span :class="priorityBadge(task.priority)" class="flex-shrink-0 text-xs">{{ priorityLabel(task.priority) }}</span>
            </div>
            <div class="flex items-center gap-2 text-xs text-slate-400">
              <span v-if="task.project" :style="{ color: task.project.color }" class="truncate">{{ task.project.name }}</span>
              <span v-if="task.due_date" class="mr-auto">📅 {{ formatDate(task.due_date) }}</span>
            </div>
            <!-- Quick Status Buttons -->
            <div class="flex gap-1 mt-2" @click.stop>
              <button v-for="s in statusOptions" :key="s.key" @click="quickUpdateStatus(task, s.key)"
                      :class="['text-xs px-2 py-0.5 rounded-lg transition-colors', task.status === s.key ? s.activeClass : 'bg-slate-100 dark:bg-slate-700 text-slate-500']">
                {{ s.label }}
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- CALENDAR VIEW (Simple) -->
    <div v-else-if="viewMode === 'calendar'" class="card">
      <div class="flex items-center justify-between mb-4">
        <button @click="prevMonth" class="p-2 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-xl">→</button>
        <h3 class="font-semibold">{{ monthLabel }}</h3>
        <button @click="nextMonth" class="p-2 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-xl">←</button>
      </div>
      <div class="grid grid-cols-7 gap-1 text-center text-xs text-slate-500 mb-2">
        <span v-for="d in ['أح','ث','ث','ر','خ','ج','س']" :key="d">{{ d }}</span>
      </div>
      <div class="grid grid-cols-7 gap-1">
        <div v-for="(day, i) in calendarDays" :key="i"
             :class="['min-h-12 p-1 rounded-xl text-xs', day ? 'hover:bg-slate-50 dark:hover:bg-slate-700 cursor-pointer' : '',
                      day?.isToday && 'bg-primary-50 dark:bg-primary-900/30',
                      selectedDay === day?.date && 'ring-2 ring-primary-600']"
             @click="day && selectDay(day.date)">
          <p v-if="day" :class="['font-medium mb-1', day.isToday && 'text-primary-600']">{{ day.num }}</p>
          <div v-if="day" class="space-y-0.5">
            <div v-for="t in day.tasks.slice(0,2)" :key="t.id" :style="{ backgroundColor: t.project?.color + '20' }"
                 class="rounded px-1 truncate text-[10px] leading-4">{{ t.title }}</div>
            <div v-if="day.tasks.length > 2" class="text-slate-400 text-[10px]">+{{ day.tasks.length - 2 }}</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Create Task Modal -->
  <Modal v-model="showCreate" title="مهمة جديدة">
    <TaskForm @saved="onTaskSaved" @cancel="showCreate = false" />
  </Modal>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue'
import { useTasksStore } from '@/stores/tasks'
import { taskApi, projectApi, clientApi } from '@/api'
import Modal from '@/components/ui/Modal.vue'
import TaskForm from '@/components/tasks/TaskForm.vue'
import dayjs from 'dayjs'

const store   = useTasksStore()
const loading = ref(false)
const viewMode = ref('list')
const showCreate = ref(false)
const selectedDay = ref(null)
const currentMonth = ref(dayjs())

const views = [
  { key: 'list',     icon: '☰',  label: 'قائمة' },
  { key: 'kanban',   icon: '⊞',  label: 'كانبان' },
  { key: 'calendar', icon: '📅', label: 'تقويم' },
]

const filters = reactive({ search: '', status: '', priority: '' })
const tasks   = computed(() => store.tasks)

const kanbanCols = [
  { key: 'todo',        label: 'للتنفيذ', dotClass: 'bg-slate-400' },
  { key: 'in_progress', label: 'جاري',    dotClass: 'bg-blue-500'  },
  { key: 'done',        label: 'منجز',    dotClass: 'bg-emerald-500' },
]

const statusOptions = [
  { key: 'todo',        label: 'للتنفيذ', activeClass: 'bg-slate-200 text-slate-700' },
  { key: 'in_progress', label: 'جاري',    activeClass: 'bg-blue-100 text-blue-700'   },
  { key: 'done',        label: 'منجز',    activeClass: 'bg-emerald-100 text-emerald-700' },
]

function getColTasks(key) { return tasks.value.filter(t => t.status === key) }
function formatDate(d) { return dayjs(d).format('DD/MM') }
function formatMins(m) { const h = Math.floor(m/60); const min = m%60; return h ? `${h}س ${min}د` : `${min}د` }
function priorityLabel(p) { return { low: 'منخفض', medium: 'متوسط', high: 'عالي' }[p] || p }
function statusLabel(s) { return { todo: 'للتنفيذ', in_progress: 'جاري', done: 'منجز' }[s] || s }
function priorityBadge(p) { return { low: 'badge-low', medium: 'badge-medium', high: 'badge-high' }[p] || '' }
function statusBadge(s) { return { todo: 'badge-todo', in_progress: 'badge-progress', done: 'badge-done' }[s] || '' }
function statusDot(s) { return { todo: 'border-slate-300 hover:border-blue-400', in_progress: 'border-blue-500 bg-blue-100', done: 'border-emerald-500 bg-emerald-500' }[s] || '' }

async function quickStatus(task) {
  const next = { todo: 'in_progress', in_progress: 'done', done: 'todo' }
  await store.updateTask(task.id, { status: next[task.status] })
}

async function quickUpdateStatus(task, status) {
  await store.updateTask(task.id, { status })
}

function onTaskSaved() {
  showCreate.value = false
  loadTasks()
}

// Calendar
const monthLabel = computed(() => currentMonth.value.locale('ar').format('MMMM YYYY'))
function prevMonth() { currentMonth.value = currentMonth.value.subtract(1, 'month') }
function nextMonth() { currentMonth.value = currentMonth.value.add(1, 'month') }
function selectDay(date) { selectedDay.value = date }

const calendarDays = computed(() => {
  const start  = currentMonth.value.startOf('month')
  const end    = currentMonth.value.endOf('month')
  const days   = []
  const offset = start.day()

  for (let i = 0; i < offset; i++) days.push(null)
  for (let d = 1; d <= end.date(); d++) {
    const date = currentMonth.value.date(d).format('YYYY-MM-DD')
    days.push({
      num: d, date,
      isToday: date === dayjs().format('YYYY-MM-DD'),
      tasks: tasks.value.filter(t => t.due_date === date),
    })
  }
  return days
})

let searchTimeout = null
watch(filters, () => {
  clearTimeout(searchTimeout)
  searchTimeout = setTimeout(loadTasks, 400)
}, { deep: true })

async function loadTasks() {
  loading.value = true
  try {
    await store.fetchTasks({ ...filters, per_page: 100 })
  } finally {
    loading.value = false
  }
}

onMounted(loadTasks)
</script>
