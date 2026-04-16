<template>
  <form @submit.prevent="submit" class="space-y-4">
    <div>
      <label class="label">اسم المشروع *</label>
      <input v-model="form.name" class="input" placeholder="اسم المشروع..." required />
    </div>
    <div>
      <label class="label">العميل *</label>
      <select v-model="form.client_id" class="input" required>
        <option value="">-- اختر العميل --</option>
        <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }}</option>
      </select>
    </div>
    <div>
      <label class="label">الوصف</label>
      <textarea v-model="form.description" class="input min-h-16 resize-none" placeholder="وصف المشروع..."></textarea>
    </div>
    <div class="grid grid-cols-2 gap-3">
      <div>
        <label class="label">الحالة</label>
        <select v-model="form.status" class="input">
          <option value="active">نشط</option>
          <option value="paused">متوقف</option>
          <option value="completed">مكتمل</option>
          <option value="cancelled">ملغى</option>
        </select>
      </div>
      <div>
        <label class="label">الميزانية ($)</label>
        <input v-model="form.budget" type="number" min="0" class="input" placeholder="0" />
      </div>
      <div>
        <label class="label">تاريخ البداية</label>
        <input v-model="form.start_date" type="date" class="input" />
      </div>
      <div>
        <label class="label">تاريخ النهاية</label>
        <input v-model="form.end_date" type="date" class="input" />
      </div>
    </div>
    <div>
      <label class="label">لون المشروع</label>
      <div class="flex gap-2 flex-wrap mt-1">
        <button v-for="c in colors" :key="c" type="button" @click="form.color = c"
                :style="{ backgroundColor: c }"
                :class="['w-8 h-8 rounded-lg transition-transform', form.color === c && 'ring-2 ring-offset-1 ring-slate-500 scale-110']">
        </button>
      </div>
    </div>
    <div v-if="error" class="bg-red-50 text-red-600 p-3 rounded-xl text-sm">{{ error }}</div>
    <div class="flex gap-3">
      <button type="submit" :disabled="saving" class="btn-primary flex-1">
        {{ saving ? 'جاري الحفظ...' : (project ? 'تحديث' : 'إنشاء المشروع') }}
      </button>
      <button type="button" @click="$emit('cancel')" class="btn-secondary">إلغاء</button>
    </div>
  </form>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { projectApi, clientApi } from '@/api'

const props  = defineProps({ project: Object })
const emit   = defineEmits(['saved', 'cancel'])
const saving = ref(false)
const error  = ref('')
const clients = ref([])
const colors  = ['#6366f1','#8b5cf6','#06b6d4','#10b981','#f59e0b','#ef4444','#ec4899','#0ea5e9']

const form = reactive({
  name:        props.project?.name || '',
  client_id:   props.project?.client_id || '',
  description: props.project?.description || '',
  status:      props.project?.status || 'active',
  budget:      props.project?.budget || '',
  start_date:  props.project?.start_date || '',
  end_date:    props.project?.end_date || '',
  color:       props.project?.color || '#6366f1',
})

async function submit() {
  saving.value = true; error.value = ''
  try {
    if (props.project) { await projectApi.update(props.project.id, form) }
    else               { await projectApi.store(form) }
    emit('saved')
  } catch (e) {
    error.value = e.response?.data?.message || 'حدث خطأ'
  } finally { saving.value = false }
}

onMounted(async () => {
  const { data } = await clientApi.list()
  clients.value = data.data || data
})
</script>
