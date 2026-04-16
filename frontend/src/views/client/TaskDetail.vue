<template>
  <div v-if="task" class="space-y-4">
    <!-- Back -->
    <router-link to="/client/tasks" class="flex items-center gap-2 text-sm text-primary-600">
      → رجوع للمهام
    </router-link>

    <!-- Task Header -->
    <div class="card space-y-3">
      <div class="flex items-start justify-between gap-3">
        <h1 class="text-xl font-bold text-slate-800 dark:text-white leading-tight">{{ task.title }}</h1>
        <span :class="statusBadge(task.status)" class="flex-shrink-0 text-sm">{{ statusLabel(task.status) }}</span>
      </div>
      <div class="flex flex-wrap gap-2 text-xs">
        <span v-if="task.project" :style="{ color: task.project.color }" class="font-semibold">
          📁 {{ task.project.name }}
        </span>
        <span v-if="task.due_date" class="text-slate-400">📅 {{ formatDate(task.due_date) }}</span>
        <span :class="priorityBadge(task.priority)">{{ priorityLabel(task.priority) }}</span>
      </div>
      <p v-if="task.description" class="text-sm text-slate-600 dark:text-slate-400 whitespace-pre-wrap">{{ task.description }}</p>

      <!-- Priority Raise -->
      <button v-if="task.priority !== 'high' && task.status !== 'done'"
              @click="raisePriority"
              class="w-full py-2.5 bg-amber-50 dark:bg-amber-900/20 text-amber-700 dark:text-amber-400 rounded-xl text-sm font-medium hover:bg-amber-100 transition-colors">
        ↑ رفع أولوية هذه المهمة
      </button>
    </div>

    <!-- Attachments -->
    <div v-if="task.attachments?.length > 0" class="card">
      <h3 class="font-semibold text-sm mb-3">المرفقات</h3>
      <div class="grid grid-cols-3 gap-2">
        <a v-for="att in task.attachments" :key="att.id" :href="att.url" target="_blank"
           class="bg-slate-50 dark:bg-slate-700 rounded-xl p-3 text-center hover:bg-slate-100 dark:hover:bg-slate-600 transition-colors">
          <span class="text-2xl block">{{ attIcon(att.type) }}</span>
          <p class="text-xs text-slate-500 truncate mt-1">{{ att.original_name }}</p>
        </a>
      </div>
    </div>

    <!-- Comments -->
    <div class="card">
      <h3 class="font-semibold text-sm mb-4">التعليقات ({{ task.comments?.length || 0 }})</h3>

      <div class="space-y-4 mb-4">
        <div v-for="comment in task.comments" :key="comment.id"
             :class="['flex gap-3 transition-opacity duration-200', comment._pending && 'opacity-60']">
          <div :class="['w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold flex-shrink-0',
                        comment.user?.role === 'admin' ? 'bg-primary-100 text-primary-700' : 'bg-emerald-100 text-emerald-700']">
            {{ comment.user?.name?.[0] }}
          </div>
          <div class="flex-1">
            <div :class="['rounded-2xl rounded-tr-none px-4 py-3',
                          comment.user?.role === 'admin' ? 'bg-primary-50 dark:bg-primary-900/20' : 'bg-slate-50 dark:bg-slate-700']">
              <div class="flex items-center gap-2 mb-1">
                <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">{{ comment.user?.name }}</span>
                <span v-if="comment.user?.role === 'admin'" class="badge bg-primary-100 text-primary-700 text-xs">المدير</span>
              </div>
              <p class="text-sm text-slate-700 dark:text-slate-300">{{ comment.body }}</p>
            </div>
            <p class="text-xs text-slate-400 mt-1 mr-4">
              {{ comment._pending ? 'جاري الإرسال...' : formatDateTime(comment.created_at) }}
            </p>
          </div>
        </div>

        <div v-if="!task.comments?.length" class="text-center py-6 text-slate-400 text-sm">
          لا توجد تعليقات. ابدأ المحادثة!
        </div>
      </div>

      <!-- Add Comment -->
      <div class="border-t border-slate-100 dark:border-slate-700 pt-4 space-y-2">
        <div class="flex gap-2">
          <div class="w-8 h-8 bg-emerald-100 rounded-full flex items-center justify-center text-emerald-700 font-bold text-sm flex-shrink-0">
            {{ auth.user?.name?.[0] }}
          </div>
          <div class="flex-1 flex gap-2">
            <input v-model="newComment" class="input flex-1" placeholder="اكتب تعليقاً..."
                   @keyup.enter="addComment" :disabled="sendingComment" />
            <button @click="addComment" :disabled="!newComment.trim() || sendingComment"
                    class="btn-primary px-4 text-sm">
              إرسال
            </button>
          </div>
        </div>
        <p v-if="commentError" class="text-xs text-red-500 text-center">{{ commentError }}</p>
      </div>
    </div>
  </div>

  <div v-else class="flex justify-center py-16">
    <div class="w-8 h-8 border-4 border-primary-600 border-t-transparent rounded-full animate-spin"></div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { clientTaskApi } from '@/api'
import dayjs from 'dayjs'

const route          = useRoute()
const auth           = useAuthStore()
const task           = ref(null)
const newComment     = ref('')
const sendingComment = ref(false)
const commentError   = ref('')

function formatDate(d)     { return dayjs(d).format('DD/MM/YYYY') }
function formatDateTime(d) { return dayjs(d).format('DD/MM HH:mm') }
function attIcon(t)        { return { image: '🖼️', audio: '🎵', video: '🎬', document: '📄' }[t] || '📎' }
function priorityLabel(p)  { return { low: 'منخفض', medium: 'متوسط', high: 'عالي' }[p] || p }
function priorityBadge(p)  { return { low: 'badge-low', medium: 'badge-medium', high: 'badge-high' }[p] || '' }
function statusBadge(s)    { return { todo: 'badge-todo', in_progress: 'badge-progress', done: 'badge-done' }[s] || 'badge' }
function statusLabel(s)    { return { todo: 'للتنفيذ', in_progress: 'جاري', done: 'منجز' }[s] || s }

async function raisePriority() {
  const next = { low: 'medium', medium: 'high' }
  const np = next[task.value.priority]
  if (!np) return
  await clientTaskApi.updatePriority(task.value.id, np)
  task.value.priority = np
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
    const { data } = await clientTaskApi.addComment(task.value.id, body)
    // Replace temp with server response
    const idx = task.value.comments.findIndex(c => c.id === tempId)
    if (idx !== -1) task.value.comments.splice(idx, 1, data)
  } catch (e) {
    // Roll back optimistic comment
    task.value.comments = task.value.comments.filter(c => c.id !== tempId)
    commentError.value = 'تعذّر إرسال التعليق. حاول مجدداً.'
    newComment.value   = body   // restore text so user can retry
  } finally {
    sendingComment.value = false
  }
}

onMounted(async () => {
  const { data } = await clientTaskApi.show(route.params.id)
  task.value = data
})
</script>
