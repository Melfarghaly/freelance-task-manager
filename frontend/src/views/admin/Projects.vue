<template>
  <div class="space-y-4">
    <div class="flex flex-wrap gap-3 items-center justify-between">
      <div class="flex gap-2 flex-wrap">
        <button v-for="s in statusFilters" :key="s.key" @click="filters.status = s.key"
                :class="['badge cursor-pointer text-sm px-3 py-1.5', filters.status === s.key ? 'bg-primary-600 text-white' : 'bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300']">
          {{ s.label }}
        </button>
      </div>
      <button @click="showCreate = true" class="btn-primary">+ مشروع جديد</button>
    </div>

    <div v-if="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
      <div v-for="i in 6" :key="i" class="card animate-pulse h-36"></div>
    </div>

    <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
      <div v-for="project in filteredProjects" :key="project.id"
           class="card hover:shadow-md transition-all cursor-pointer group border-t-4"
           :style="{ borderTopColor: project.color }">
        <div class="flex items-start justify-between mb-3">
          <div>
            <h3 class="font-bold text-slate-800 dark:text-white">{{ project.name }}</h3>
            <p class="text-xs text-slate-400 mt-0.5">
              <span class="inline-flex items-center gap-1">
                <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: project.client?.color }"></span>
                {{ project.client?.name }}
              </span>
            </p>
          </div>
          <div class="flex gap-1 opacity-0 group-hover:opacity-100 transition-opacity" @click.stop>
            <button @click="editProject(project)" class="p-1.5 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg text-slate-400 text-sm">✏️</button>
            <button @click="deleteProject(project)" class="p-1.5 hover:bg-red-50 rounded-lg text-red-400 text-sm">🗑️</button>
          </div>
        </div>

        <p v-if="project.description" class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2 mb-3">{{ project.description }}</p>

        <div class="flex items-center justify-between">
          <div class="flex items-center gap-2 text-xs text-slate-400">
            <span>📋 {{ project.tasks_count }} مهمة</span>
            <span v-if="project.end_date">· 📅 {{ formatDate(project.end_date) }}</span>
          </div>
          <span :class="statusBadge(project.status)">{{ statusLabel(project.status) }}</span>
        </div>
      </div>

      <div v-if="!filteredProjects.length && !loading" class="col-span-full text-center py-16 text-slate-400">
        <span class="text-5xl block mb-3">🗂️</span>
        <p>لا توجد مشاريع</p>
      </div>
    </div>

    <Modal v-model="showCreate" :title="editingProject ? 'تعديل المشروع' : 'مشروع جديد'">
      <ProjectForm :project="editingProject" @saved="onProjectSaved" @cancel="closeModal" />
    </Modal>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { projectApi } from '@/api'
import Modal from '@/components/ui/Modal.vue'
import ProjectForm from '@/components/ui/ProjectForm.vue'
import dayjs from 'dayjs'

const projects       = ref([])
const loading        = ref(false)
const showCreate     = ref(false)
const editingProject = ref(null)
const filters        = ref({ status: '' })

const statusFilters = [
  { key: '', label: 'الكل' }, { key: 'active', label: 'نشط' },
  { key: 'paused', label: 'متوقف' }, { key: 'completed', label: 'مكتمل' },
]

const filteredProjects = computed(() => {
  if (!filters.value.status) return projects.value
  return projects.value.filter(p => p.status === filters.value.status)
})

function formatDate(d) { return dayjs(d).format('DD/MM/YYYY') }
function statusLabel(s) { return { active: 'نشط', paused: 'متوقف', completed: 'مكتمل', cancelled: 'ملغى' }[s] || s }
function statusBadge(s) {
  return {
    active: 'badge bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
    paused: 'badge bg-amber-100 text-amber-700',
    completed: 'badge bg-slate-100 text-slate-600',
    cancelled: 'badge bg-red-100 text-red-600',
  }[s] || 'badge'
}

function editProject(p) { editingProject.value = p; showCreate.value = true }
function closeModal()   { showCreate.value = false; editingProject.value = null }

async function deleteProject(p) {
  if (!confirm(`حذف المشروع "${p.name}"؟`)) return
  await projectApi.delete(p.id)
  projects.value = projects.value.filter(x => x.id !== p.id)
}

async function onProjectSaved() {
  closeModal(); await loadProjects()
}

async function loadProjects() {
  loading.value = true
  try {
    const { data } = await projectApi.list()
    projects.value = data
  } finally { loading.value = false }
}

onMounted(loadProjects)
</script>
