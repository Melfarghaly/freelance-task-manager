<template>
  <form @submit.prevent="submit" class="space-y-4">
    <div>
      <label class="label">عنوان المهمة *</label>
      <input v-model="form.title" class="input" placeholder="أدخل عنوان المهمة..." required />
    </div>
    <div>
      <label class="label">الوصف</label>
      <textarea v-model="form.description" class="input min-h-20 resize-none" placeholder="وصف تفصيلي للمهمة..."></textarea>
    </div>
    <div class="grid grid-cols-2 gap-3">
      <div>
        <label class="label">العميل *</label>
        <select v-model="form.client_id" @change="loadProjects" class="input" required>
          <option value="">-- اختر العميل --</option>
          <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }}</option>
        </select>
      </div>
      <div>
        <label class="label">المشروع *</label>
        <select v-model="form.project_id" class="input" required :disabled="!form.client_id">
          <option value="">-- اختر المشروع --</option>
          <option v-for="p in projects" :key="p.id" :value="p.id">{{ p.name }}</option>
        </select>
      </div>
    </div>
    <div class="grid grid-cols-2 gap-3">
      <div>
        <label class="label">الحالة</label>
        <select v-model="form.status" class="input">
          <option value="todo">للتنفيذ</option>
          <option value="in_progress">جاري</option>
          <option value="done">منجز</option>
        </select>
      </div>
      <div>
        <label class="label">الأولوية</label>
        <select v-model="form.priority" class="input">
          <option value="low">منخفضة</option>
          <option value="medium">متوسطة</option>
          <option value="high">عالية</option>
        </select>
      </div>
    </div>
    <div class="grid grid-cols-2 gap-3">
      <div>
        <label class="label">تاريخ الاستحقاق</label>
        <input v-model="form.due_date" type="date" class="input" />
      </div>
      <div>
        <label class="label">الساعات المقدرة</label>
        <input v-model="form.estimated_hours" type="number" step="0.5" min="0" class="input" placeholder="0" />
      </div>
    </div>
    <div v-if="error" class="bg-red-50 text-red-600 p-3 rounded-xl text-sm">{{ error }}</div>
    <div class="flex gap-3 pt-2">
      <button type="submit" :disabled="saving" class="btn-primary flex-1">
        {{ saving ? 'جاري الحفظ...' : 'حفظ المهمة' }}
      </button>
      <button type="button" @click="$emit('cancel')" class="btn-secondary">إلغاء</button>
    </div>
  </form>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useTasksStore } from '@/stores/tasks'
import { clientApi, projectApi } from '@/api'

const emit    = defineEmits(['saved', 'cancel'])
const props   = defineProps({ task: Object })
const store   = useTasksStore()
const saving  = ref(false)
const error   = ref('')
const clients  = ref([])
const projects = ref([])

const form = reactive({
  title: props.task?.title || '',
  description: props.task?.description || '',
  client_id: props.task?.client_id || '',
  project_id: props.task?.project_id || '',
  status: props.task?.status || 'todo',
  priority: props.task?.priority || 'medium',
  due_date: props.task?.due_date || '',
  estimated_hours: props.task?.estimated_hours || '',
})

async function loadProjects() {
  form.project_id = ''
  if (!form.client_id) { projects.value = []; return }
  const { data } = await projectApi.list({ client_id: form.client_id })
  projects.value = data
}

async function submit() {
  saving.value = true; error.value = ''
  try {
    if (props.task) {
      await store.updateTask(props.task.id, form)
    } else {
      await store.createTask(form)
    }
    emit('saved')
  } catch (e) {
    error.value = e.response?.data?.message || 'حدث خطأ'
  } finally {
    saving.value = false
  }
}

onMounted(async () => {
  const { data } = await clientApi.list()
  clients.value = data.data || data
  if (form.client_id) await loadProjects()
})
</script>
