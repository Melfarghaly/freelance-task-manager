<template>
  <div class="space-y-5">
    <!-- Welcome -->
    <div class="bg-gradient-to-l from-primary-600 to-indigo-600 rounded-3xl p-5 text-white relative overflow-hidden">
      <p class="text-primary-200 text-sm mb-1">مرحباً،</p>
      <h1 class="text-2xl font-bold">{{ auth.user?.name }}</h1>
      <p class="text-primary-100 text-sm mt-1">هنا تجد ملخص مشاريعك ومهامك</p>
      <button @click="showForm = true"
              class="absolute top-4 left-4 w-10 h-10 rounded-full bg-white/20 hover:bg-white/30
                     text-white text-2xl font-bold flex items-center justify-center transition-colors
                     active:scale-95 backdrop-blur-sm">
        +
      </button>
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-2 gap-3">
      <div class="card border-t-4 border-blue-500 text-center">
        <p class="text-3xl font-bold text-slate-800 dark:text-white">{{ stats.total }}</p>
        <p class="text-xs text-slate-400 mt-0.5">إجمالي المهام</p>
      </div>
      <div class="card border-t-4 border-emerald-500 text-center">
        <p class="text-3xl font-bold text-emerald-600">{{ stats.done }}</p>
        <p class="text-xs text-slate-400 mt-0.5">مهام منجزة</p>
      </div>
      <div class="card border-t-4 border-amber-500 text-center">
        <p class="text-3xl font-bold text-amber-600">{{ stats.in_progress }}</p>
        <p class="text-xs text-slate-400 mt-0.5">جاري التنفيذ</p>
      </div>
      <div class="card border-t-4 border-red-400 text-center">
        <p class="text-3xl font-bold text-red-500">{{ stats.high_priority }}</p>
        <p class="text-xs text-slate-400 mt-0.5">أولوية عالية</p>
      </div>
    </div>

    <!-- Active Tasks -->
    <div>
      <div class="flex items-center justify-between mb-3">
        <h2 class="font-bold text-slate-800 dark:text-white">المهام الجارية</h2>
        <router-link to="/client/tasks" class="text-primary-600 text-sm">عرض الكل</router-link>
      </div>
      <div class="space-y-3">
        <div v-for="task in activeTasks" :key="task.id"
             @click="$router.push(`/client/tasks/${task.id}`)"
             class="card cursor-pointer hover:shadow-md transition-shadow flex items-center gap-3">
          <div :class="['w-3 h-3 rounded-full flex-shrink-0', priorityDot(task.priority)]"></div>
          <div class="flex-1 min-w-0">
            <p class="font-medium text-sm text-slate-800 dark:text-white truncate">{{ task.title }}</p>
            <div class="flex items-center gap-2 mt-0.5 text-xs">
              <span v-if="task.project" :style="{ color: task.project.color }">{{ task.project.name }}</span>
              <span v-if="task.due_date" class="text-slate-400">· {{ formatDate(task.due_date) }}</span>
            </div>
          </div>
          <span :class="priorityBadge(task.priority)" class="text-xs flex-shrink-0">
            {{ priorityLabel(task.priority) }}
          </span>
        </div>
        <div v-if="!activeTasks.length" class="text-center py-8 text-slate-400">
          <span class="text-3xl block mb-2">🎉</span>
          <p class="text-sm">لا توجد مهام جارية</p>
        </div>
      </div>
    </div>

    <!-- Raise Priority Tasks -->
    <div v-if="todoTasks.length > 0">
      <div class="flex items-center justify-between mb-3">
        <h2 class="font-bold text-slate-800 dark:text-white">رفع أولوية مهمة</h2>
      </div>
      <div class="space-y-2">
        <div v-for="task in todoTasks.slice(0, 3)" :key="task.id"
             class="flex items-center gap-3 p-3 bg-slate-50 dark:bg-slate-700 rounded-xl">
          <div class="flex-1 min-w-0">
            <p class="text-sm font-medium text-slate-800 dark:text-white truncate">{{ task.title }}</p>
          </div>
          <button @click="raisePriority(task)"
                  :disabled="task.priority === 'high'"
                  :class="['text-xs px-3 py-1 rounded-lg transition-colors', task.priority === 'high' ? 'bg-red-100 text-red-600 cursor-not-allowed' : 'bg-amber-100 text-amber-700 hover:bg-amber-200']">
            {{ task.priority === 'high' ? '🔴 عالية' : '↑ رفع' }}
          </button>
        </div>
      </div>
    </div>

    <!-- New Task Form -->
    <ClientTaskForm v-model="showForm" @created="onTaskCreated" />
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { clientTaskApi } from '@/api'
import ClientTaskForm from '@/components/tasks/ClientTaskForm.vue'
import dayjs from 'dayjs'

const auth     = useAuthStore()
const tasks    = ref([])
const showForm = ref(false)

const stats = computed(() => ({
  total:         tasks.value.length,
  done:          tasks.value.filter(t => t.status === 'done').length,
  in_progress:   tasks.value.filter(t => t.status === 'in_progress').length,
  high_priority: tasks.value.filter(t => t.priority === 'high' && t.status !== 'done').length,
}))

const activeTasks = computed(() => tasks.value.filter(t => t.status === 'in_progress').slice(0, 5))
const todoTasks   = computed(() => tasks.value.filter(t => t.status === 'todo'))

function formatDate(d) { return dayjs(d).format('DD/MM') }
function priorityDot(p) { return { low: 'bg-slate-400', medium: 'bg-amber-400', high: 'bg-red-500' }[p] || 'bg-slate-400' }
function priorityBadge(p) { return { low: 'badge-low', medium: 'badge-medium', high: 'badge-high' }[p] || '' }
function priorityLabel(p) { return { low: 'منخفض', medium: 'متوسط', high: 'عالي' }[p] || p }

async function raisePriority(task) {
  const next = { low: 'medium', medium: 'high', high: 'high' }
  const newPriority = next[task.priority]
  await clientTaskApi.updatePriority(task.id, newPriority)
  task.priority = newPriority
}

function onTaskCreated(task) {
  tasks.value.unshift(task)
}

onMounted(async () => {
  const { data } = await clientTaskApi.list({ per_page: 50 })
  tasks.value = data.data || data
})
</script>
