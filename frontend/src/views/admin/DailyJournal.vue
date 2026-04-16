<template>
  <div class="space-y-4 max-w-2xl mx-auto">
    <!-- Date Nav -->
    <div class="card flex items-center justify-between">
      <button @click="changeDate(-1)" class="p-2 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-xl text-lg">←</button>
      <div class="text-center">
        <h2 class="font-bold text-lg text-slate-800 dark:text-white">{{ displayDate }}</h2>
        <p class="text-xs text-slate-400">{{ isToday ? 'اليوم' : '' }}</p>
      </div>
      <button @click="changeDate(1)" :disabled="isToday" class="p-2 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-xl text-lg disabled:opacity-30">→</button>
    </div>

    <!-- Stats Strip -->
    <div class="grid grid-cols-2 gap-3">
      <div class="card text-center border-t-4 border-blue-500">
        <p class="text-3xl font-bold text-slate-800 dark:text-white">{{ data?.total_hours || 0 }}</p>
        <p class="text-xs text-slate-400">ساعات مسجلة</p>
      </div>
      <div class="card text-center border-t-4 border-emerald-500">
        <p class="text-3xl font-bold text-slate-800 dark:text-white">${{ data?.total_earnings || 0 }}</p>
        <p class="text-xs text-slate-400">أرباح اليوم</p>
      </div>
    </div>

    <!-- Quick Task Add -->
    <div class="card">
      <h3 class="font-semibold text-sm mb-3">📋 إضافة مهمة سريعة</h3>
      <div class="flex gap-2">
        <input v-model="quickTask" class="input flex-1" placeholder="عنوان المهمة..." @keyup.enter="addQuickTask" />
        <button @click="showTaskForm = true" class="btn-secondary text-sm px-3">تفصيل</button>
        <button @click="addQuickTask" :disabled="!quickTask" class="btn-primary text-sm px-4">+ إضافة</button>
      </div>
    </div>

    <!-- Today's Tasks -->
    <div class="card">
      <div class="flex items-center justify-between mb-3">
        <h3 class="font-semibold text-sm">✅ مهام اليوم ({{ data?.tasks?.length || 0 }})</h3>
      </div>
      <div class="space-y-2">
        <div v-for="task in data?.tasks" :key="task.id"
             class="flex items-center gap-3 p-3 bg-slate-50 dark:bg-slate-700 rounded-xl group">
          <button @click="toggleTaskStatus(task)"
                  :class="['w-5 h-5 rounded-full border-2 flex-shrink-0 transition-all', task.status === 'done' ? 'bg-emerald-500 border-emerald-500' : 'border-slate-300']">
            <span v-if="task.status === 'done'" class="text-white text-xs flex items-center justify-center">✓</span>
          </button>
          <div class="flex-1 min-w-0">
            <p :class="['text-sm font-medium', task.status === 'done' && 'line-through text-slate-400']">{{ task.title }}</p>
            <div class="flex items-center gap-2 mt-0.5 text-xs text-slate-400">
              <span v-if="task.project" :style="{ color: task.project.color }">{{ task.project.name }}</span>
              <span v-if="task.total_minutes">⏱️ {{ formatMins(task.total_minutes) }}</span>
            </div>
          </div>
          <span :class="priorityDot(task.priority)" class="w-2 h-2 rounded-full flex-shrink-0"></span>
          <button @click="startTimer(task)" v-if="task.status !== 'done'"
                  :class="['opacity-0 group-hover:opacity-100 text-xs px-2 py-1 rounded-lg transition-all', timer.activeLog?.task_id === task.id ? 'bg-red-100 text-red-600' : 'bg-emerald-100 text-emerald-600']">
            {{ timer.activeLog?.task_id === task.id ? '■' : '▶' }}
          </button>
        </div>
        <div v-if="!data?.tasks?.length" class="text-center py-6 text-slate-400 text-sm">
          <span class="text-3xl block mb-2">📭</span>لا توجد مهام لهذا اليوم
        </div>
      </div>
    </div>

    <!-- Daily Notes (Notebook style) -->
    <div class="card">
      <div class="flex items-center gap-2 mb-3">
        <span class="text-xl">📓</span>
        <h3 class="font-semibold text-sm">ملاحظات اليوم</h3>
        <span v-if="notesSaved" class="text-xs text-emerald-600 mr-auto">✓ تم الحفظ</span>
      </div>
      <textarea v-model="notes"
                class="w-full bg-amber-50 dark:bg-amber-900/20 border-0 rounded-xl p-4 min-h-40 text-sm leading-8 resize-none focus:outline-none focus:ring-2 focus:ring-amber-300"
                style="background-image: repeating-linear-gradient(transparent, transparent 31px, #fcd34d33 31px, #fcd34d33 32px);"
                placeholder="اكتب ملاحظاتك اليومية هنا..."
                @input="debounceSave" />
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { dailyApi, taskApi } from '@/api'
import { useTimerStore } from '@/stores/timer'
import dayjs from 'dayjs'

const timer    = useTimerStore()
const date     = ref(dayjs().format('YYYY-MM-DD'))
const data     = ref(null)
const notes    = ref('')
const notesSaved = ref(false)
const quickTask = ref('')
let saveTimeout = null

const displayDate = computed(() => dayjs(date.value).format('dddd، DD MMMM YYYY'))
const isToday     = computed(() => date.value === dayjs().format('YYYY-MM-DD'))

function changeDate(n) {
  date.value = dayjs(date.value).add(n, 'day').format('YYYY-MM-DD')
}

function formatMins(m) { const h = Math.floor(m/60); const min = m%60; return h ? `${h}س ${min}د` : `${min}د` }
function priorityDot(p) { return { low: 'bg-slate-400', medium: 'bg-amber-400', high: 'bg-red-500' }[p] || 'bg-slate-400' }

async function toggleTaskStatus(task) {
  const next = { todo: 'in_progress', in_progress: 'done', done: 'todo' }
  await taskApi.update(task.id, { status: next[task.status] })
  task.status = next[task.status]
}

async function startTimer(task) {
  if (timer.activeLog?.task_id === task.id) {
    await timer.stop()
  } else {
    await timer.start(task.id)
  }
}

async function addQuickTask() {
  if (!quickTask.value.trim()) return
  // Just add as note entry - in production link to client/project
  notes.value += `\n☐ ${quickTask.value}`
  quickTask.value = ''
  await debounceSave()
}

function debounceSave() {
  notesSaved.value = false
  clearTimeout(saveTimeout)
  saveTimeout = setTimeout(saveNotes, 800)
}

async function saveNotes() {
  await dailyApi.update({ date: date.value, notes: notes.value })
  notesSaved.value = true
  setTimeout(() => { notesSaved.value = false }, 2000)
}

async function load() {
  const { data: d } = await dailyApi.show(date.value)
  data.value  = d
  notes.value = d.log?.notes || ''
}

watch(date, load)
onMounted(load)
</script>
