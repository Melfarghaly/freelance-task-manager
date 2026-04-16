<template>
  <div v-if="task" class="space-y-4 max-w-4xl mx-auto">
    <!-- Breadcrumb -->
    <div class="flex items-center gap-2 text-sm text-slate-500">
      <router-link to="/tasks" class="hover:text-primary-600">المهام</router-link>
      <span>/</span>
      <span class="text-slate-800 dark:text-white font-medium truncate">{{ task.title }}</span>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
      <!-- Main Content -->
      <div class="lg:col-span-2 space-y-4">
        <!-- Task Header -->
        <div class="card">
          <div class="flex items-start justify-between gap-4 mb-4">
            <div class="flex-1">
              <div v-if="!editing" class="flex items-start gap-3">
                <h1 class="text-xl font-bold text-slate-800 dark:text-white">{{ task.title }}</h1>
                <button @click="editing = true" class="text-slate-400 hover:text-primary-600 mt-1">✏️</button>
              </div>
              <input v-else v-model="editForm.title" class="input text-xl font-bold" @keyup.enter="saveEdit" @blur="saveEdit" />
            </div>
            <div class="flex items-center gap-2">
              <select v-model="task.status" @change="updateField('status', task.status)" class="input w-32 text-sm">
                <option value="todo">للتنفيذ</option>
                <option value="in_progress">جاري</option>
                <option value="done">منجز</option>
              </select>
            </div>
          </div>
          <div v-if="task.description" class="text-sm text-slate-600 dark:text-slate-400 whitespace-pre-wrap">{{ task.description }}</div>

          <!-- Timer -->
          <div class="mt-4 flex items-center gap-3 p-3 bg-slate-50 dark:bg-slate-700 rounded-xl">
            <span class="text-2xl">⏱️</span>
            <div class="flex-1">
              <p class="text-sm font-medium">{{ formatMins(task.total_minutes) }} مسجلة</p>
              <p class="text-xs text-slate-400">{{ task.estimated_hours ? `من أصل ${task.estimated_hours} ساعة` : 'لا يوجد تقدير' }}</p>
            </div>
            <button v-if="!timer.isRunning" @click="startTimer" class="btn-success text-sm px-4">
              ▶ ابدأ
            </button>
            <button v-else-if="timer.activeLog?.task_id === task.id" @click="stopTimer" class="btn-danger text-sm px-4">
              ■ {{ timer.formattedTime }}
            </button>
          </div>
        </div>

        <!-- Attachments -->
        <div class="card">
          <div class="flex items-center justify-between mb-3">
            <h3 class="font-semibold text-sm">المرفقات ({{ task.attachments?.length || 0 }})</h3>
            <label class="btn-secondary text-xs cursor-pointer">
              📎 إضافة
              <input type="file" class="hidden" @change="uploadFile" multiple />
            </label>
          </div>
          <div v-if="task.attachments?.length > 0" class="grid grid-cols-3 sm:grid-cols-4 gap-2">
            <a v-for="att in task.attachments" :key="att.id" :href="att.url" target="_blank"
               class="bg-slate-50 dark:bg-slate-700 rounded-xl p-2 hover:bg-slate-100 dark:hover:bg-slate-600 transition-colors">
              <div class="text-center">
                <span class="text-2xl">{{ attIcon(att.type) }}</span>
                <p class="text-xs text-slate-600 dark:text-slate-400 truncate mt-1">{{ att.original_name }}</p>
                <p class="text-xs text-slate-400">{{ att.formatted_size }}</p>
              </div>
            </a>
          </div>
          <p v-else class="text-sm text-slate-400 text-center py-4">لا توجد مرفقات</p>
        </div>

        <!-- Comments -->
        <div class="card">
          <h3 class="font-semibold text-sm mb-4">التعليقات ({{ task.comments?.length || 0 }})</h3>
          <div class="space-y-3 mb-4">
            <div v-for="comment in task.comments" :key="comment.id"
                 :class="['flex gap-3 transition-opacity duration-200', comment._pending && 'opacity-60']">
              <div class="w-8 h-8 bg-primary-100 rounded-full flex items-center justify-center text-primary-700 font-medium text-sm flex-shrink-0">
                {{ comment.user?.name?.[0] }}
              </div>
              <div class="flex-1">
                <div class="bg-slate-50 dark:bg-slate-700 rounded-2xl rounded-tr-none px-4 py-3">
                  <p class="text-xs font-medium text-primary-600 mb-1">{{ comment.user?.name }}</p>
                  <p class="text-sm text-slate-700 dark:text-slate-300">{{ comment.body }}</p>
                </div>
                <p class="text-xs text-slate-400 mt-1 mr-4">
                  {{ comment._pending ? 'جاري الإرسال...' : formatDateTime(comment.created_at) }}
                </p>
              </div>
            </div>
            <p v-if="commentError" class="text-xs text-red-500 text-center">{{ commentError }}</p>
          </div>
          <div class="flex gap-3">
            <div class="w-8 h-8 bg-primary-600 rounded-full flex items-center justify-center text-white text-sm flex-shrink-0">{{ auth.user?.name?.[0] }}</div>
            <div class="flex-1 flex gap-2">
              <input v-model="newComment" class="input flex-1" placeholder="أضف تعليقاً..."
                     @keyup.enter="addComment" :disabled="sendingComment" />
              <button @click="addComment" :disabled="!newComment.trim() || sendingComment"
                      class="btn-primary px-4">إرسال</button>
            </div>
          </div>
        </div>
      </div>

      <!-- Sidebar Meta -->
      <div class="space-y-4">
        <div class="card space-y-4">
          <h3 class="font-semibold text-sm text-slate-700 dark:text-slate-300 pb-2 border-b border-slate-200 dark:border-slate-700">تفاصيل المهمة</h3>
          <div>
            <p class="text-xs text-slate-400 mb-1">الأولوية</p>
            <select v-model="task.priority" @change="updateField('priority', task.priority)" class="input text-sm">
              <option value="low">منخفضة</option>
              <option value="medium">متوسطة</option>
              <option value="high">عالية</option>
            </select>
          </div>
          <div>
            <p class="text-xs text-slate-400 mb-1">العميل</p>
            <div v-if="task.client" class="flex items-center gap-2">
              <span class="w-3 h-3 rounded-full" :style="{ backgroundColor: task.client.color }"></span>
              <span class="text-sm font-medium">{{ task.client.name }}</span>
            </div>
          </div>
          <div>
            <p class="text-xs text-slate-400 mb-1">المشروع</p>
            <span v-if="task.project" class="text-sm font-medium" :style="{ color: task.project.color }">{{ task.project.name }}</span>
          </div>
          <div v-if="task.due_date">
            <p class="text-xs text-slate-400 mb-1">تاريخ الاستحقاق</p>
            <p class="text-sm font-medium">📅 {{ formatDate(task.due_date) }}</p>
          </div>
          <div v-if="task.completed_at">
            <p class="text-xs text-slate-400 mb-1">تاريخ الإنجاز</p>
            <p class="text-sm font-medium text-emerald-600">✅ {{ formatDate(task.completed_at) }}</p>
          </div>
        </div>

        <!-- Time Logs -->
        <div class="card">
          <h3 class="font-semibold text-sm mb-3">سجل الوقت</h3>
          <div class="space-y-2">
            <div v-for="log in task.timeLogs" :key="log.id"
                 class="flex items-center justify-between text-xs p-2 bg-slate-50 dark:bg-slate-700 rounded-xl">
              <div>
                <p class="font-medium">{{ log.user?.name }}</p>
                <p class="text-slate-400">{{ formatDate(log.start_time) }}</p>
              </div>
              <div class="text-left">
                <p class="font-semibold">{{ log.formatted_duration }}</p>
                <p class="text-emerald-600">${{ log.earnings }}</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div v-else-if="loading" class="flex justify-center py-12">
    <div class="w-8 h-8 border-4 border-primary-600 border-t-transparent rounded-full animate-spin"></div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { useTasksStore } from '@/stores/tasks'
import { useTimerStore } from '@/stores/timer'
import { useAuthStore } from '@/stores/auth'
import { taskApi } from '@/api'
import dayjs from 'dayjs'

const route   = useRoute()
const store   = useTasksStore()
const timer   = useTimerStore()
const auth    = useAuthStore()
const loading        = ref(true)
const task           = ref(null)
const editing        = ref(false)
const newComment     = ref('')
const sendingComment = ref(false)
const commentError   = ref('')
const editForm       = reactive({ title: '' })

function formatMins(m) { const h = Math.floor(m/60); const min = m%60; return h ? `${h}س ${min}د` : `${min || 0}د` }
function formatDate(d) { return dayjs(d).format('DD/MM/YYYY') }
function formatDateTime(d) { return dayjs(d).format('DD/MM HH:mm') }
function attIcon(t) { return { image: '🖼️', audio: '🎵', video: '🎬', document: '📄' }[t] || '📎' }

async function updateField(field, value) {
  await store.updateTask(task.value.id, { [field]: value })
}

async function saveEdit() {
  if (!editForm.title.trim()) { editing.value = false; return }
  await store.updateTask(task.value.id, { title: editForm.title })
  task.value.title = editForm.title
  editing.value = false
}

async function startTimer() {
  await timer.start(task.value.id)
}

async function stopTimer() {
  const log = await timer.stop()
  if (task.value.timeLogs) task.value.timeLogs.unshift(log)
  task.value.total_minutes = (task.value.total_minutes || 0) + log.duration
}

async function addComment() {
  const body = newComment.value.trim()
  if (!body || sendingComment.value) return

  commentError.value   = ''
  sendingComment.value = true
  newComment.value     = ''

  // ── Optimistic insert ─────────────────────────────────────────
  const tempId = `temp-${Date.now()}`
  const tempComment = {
    id:         tempId,
    body,
    user:       { id: auth.user.id, name: auth.user.name, avatar: auth.user.avatar, role: auth.user.role },
    created_at: new Date().toISOString(),
    _pending:   true,
  }
  task.value.comments = task.value.comments || []
  task.value.comments.push(tempComment)

  try {
    const { data } = await taskApi.addComment(task.value.id, { body })
    // Replace temp with real server response
    const idx = task.value.comments.findIndex(c => c.id === tempId)
    if (idx !== -1) task.value.comments.splice(idx, 1, data)
  } catch (e) {
    // Roll back the optimistic comment
    task.value.comments = task.value.comments.filter(c => c.id !== tempId)
    commentError.value = 'تعذّر إرسال التعليق. حاول مجدداً.'
    newComment.value   = body   // restore text so user can retry
  } finally {
    sendingComment.value = false
  }
}

async function uploadFile(e) {
  for (const file of e.target.files) {
    const { data } = await taskApi.uploadAttachment(task.value.id, file)
    task.value.attachments = task.value.attachments || []
    task.value.attachments.push(data)
  }
}

onMounted(async () => {
  try {
    task.value = await store.fetchTask(route.params.id)
    editForm.title = task.value.title
  } finally {
    loading.value = false
  }
})
</script>
