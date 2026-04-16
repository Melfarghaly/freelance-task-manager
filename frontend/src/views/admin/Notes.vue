<template>
  <div class="space-y-4">
    <div class="flex items-center justify-between">
      <input v-model="search" class="input flex-1 max-w-xs" placeholder="🔍 بحث في الملاحظات..." />
      <button @click="showCreate = true" class="btn-primary">+ ملاحظة جديدة</button>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
      <div v-for="note in filteredNotes" :key="note.id"
           @click="editNote(note)"
           :style="{ borderTopColor: note.color }"
           class="card border-t-4 cursor-pointer hover:shadow-md transition-shadow group relative">
        <div class="flex items-start justify-between mb-2">
          <h4 class="font-semibold text-sm text-slate-800 dark:text-white">{{ note.title || 'بدون عنوان' }}</h4>
          <div class="flex gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
            <button @click.stop="togglePin(note)" :class="['text-sm', note.is_pinned && 'text-amber-400']">📌</button>
            <button @click.stop="deleteNote(note)" class="text-red-400 text-sm">🗑️</button>
          </div>
        </div>
        <p class="text-sm text-slate-600 dark:text-slate-400 line-clamp-4 whitespace-pre-wrap">{{ note.content }}</p>
        <div v-if="note.tasks?.length" class="mt-3 flex flex-wrap gap-1">
          <span v-for="t in note.tasks" :key="t.id" class="badge bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-400 text-xs">{{ t.title }}</span>
        </div>
        <p class="text-xs text-slate-400 mt-3">{{ formatDate(note.updated_at) }}</p>
      </div>

      <!-- New Note Card -->
      <div @click="showCreate = true"
           class="card border-2 border-dashed border-slate-200 dark:border-slate-700 flex items-center justify-center min-h-32 cursor-pointer hover:border-primary-400 hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-all group">
        <div class="text-center">
          <span class="text-3xl group-hover:scale-110 transition-transform inline-block">+</span>
          <p class="text-sm text-slate-400 mt-1">ملاحظة جديدة</p>
        </div>
      </div>
    </div>

    <div v-if="notes.length === 0 && !loading" class="text-center py-12 text-slate-400">
      <span class="text-4xl">📝</span>
      <p class="mt-3">لا توجد ملاحظات. أنشئ ملاحظتك الأولى!</p>
    </div>
  </div>

  <!-- Note Modal -->
  <Modal v-model="showCreate" :title="editingNote ? 'تعديل ملاحظة' : 'ملاحظة جديدة'">
    <div class="space-y-4">
      <input v-model="form.title" class="input" placeholder="عنوان الملاحظة (اختياري)" />
      <textarea v-model="form.content" class="input min-h-40 resize-none" placeholder="اكتب ملاحظتك هنا..." required></textarea>

      <!-- Color Picker -->
      <div class="flex items-center gap-3">
        <span class="text-sm text-slate-600 dark:text-slate-400">اللون:</span>
        <div class="flex gap-2">
          <button v-for="c in noteColors" :key="c" @click="form.color = c"
                  :style="{ backgroundColor: c }"
                  :class="['w-7 h-7 rounded-full transition-transform', form.color === c && 'ring-2 ring-offset-2 ring-slate-500 scale-110']"></button>
        </div>
        <label class="flex items-center gap-1.5 cursor-pointer mr-auto">
          <input type="checkbox" v-model="form.is_pinned" class="rounded" />
          <span class="text-sm text-slate-600 dark:text-slate-400">📌 تثبيت</span>
        </label>
      </div>

      <div class="flex gap-3">
        <button @click="saveNote" :disabled="saving" class="btn-primary flex-1">
          {{ saving ? 'جاري الحفظ...' : 'حفظ' }}
        </button>
        <button @click="closeModal" class="btn-secondary">إلغاء</button>
      </div>
    </div>
  </Modal>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { noteApi } from '@/api'
import Modal from '@/components/ui/Modal.vue'
import dayjs from 'dayjs'

const notes   = ref([])
const loading = ref(false)
const saving  = ref(false)
const search  = ref('')
const showCreate = ref(false)
const editingNote = ref(null)

const noteColors = ['#fbbf24', '#34d399', '#60a5fa', '#f87171', '#a78bfa', '#fb923c', '#e879f9']

const form = reactive({ title: '', content: '', color: '#fbbf24', is_pinned: false })

const filteredNotes = computed(() => {
  if (!search.value) return notes.value
  const q = search.value.toLowerCase()
  return notes.value.filter(n => n.title?.toLowerCase().includes(q) || n.content?.toLowerCase().includes(q))
})

function formatDate(d) { return dayjs(d).fromNow?.() || dayjs(d).format('DD/MM') }

function editNote(note) {
  editingNote.value = note
  Object.assign(form, { title: note.title || '', content: note.content, color: note.color, is_pinned: note.is_pinned })
  showCreate.value = true
}

function closeModal() {
  showCreate.value = false
  editingNote.value = null
  Object.assign(form, { title: '', content: '', color: '#fbbf24', is_pinned: false })
}

async function saveNote() {
  if (!form.content.trim()) return
  saving.value = true
  try {
    if (editingNote.value) {
      const { data } = await noteApi.update(editingNote.value.id, form)
      const idx = notes.value.findIndex(n => n.id === editingNote.value.id)
      if (idx !== -1) notes.value[idx] = data
    } else {
      const { data } = await noteApi.store(form)
      notes.value.unshift(data)
    }
    closeModal()
  } finally {
    saving.value = false
  }
}

async function togglePin(note) {
  await noteApi.update(note.id, { is_pinned: !note.is_pinned })
  note.is_pinned = !note.is_pinned
  notes.value.sort((a, b) => b.is_pinned - a.is_pinned)
}

async function deleteNote(note) {
  if (!confirm('حذف الملاحظة؟')) return
  await noteApi.delete(note.id)
  notes.value = notes.value.filter(n => n.id !== note.id)
}

onMounted(async () => {
  loading.value = true
  const { data } = await noteApi.list()
  notes.value = data
  loading.value = false
})
</script>
