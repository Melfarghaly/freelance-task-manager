<template>
  <form @submit.prevent="submit" class="space-y-4">
    <div class="grid grid-cols-2 gap-3">
      <div class="col-span-2">
        <label class="label">اسم العميل *</label>
        <input v-model="form.name" class="input" placeholder="اسم العميل..." required />
      </div>
      <div>
        <label class="label">البريد الإلكتروني</label>
        <input v-model="form.email" type="email" class="input" placeholder="email@example.com" />
      </div>
      <div>
        <label class="label">رقم الهاتف</label>
        <input v-model="form.phone" class="input" placeholder="+966..." />
      </div>
      <div class="col-span-2">
        <label class="label">الشركة</label>
        <input v-model="form.company" class="input" placeholder="اسم الشركة..." />
      </div>
      <div>
        <label class="label">حد الميزانية ($)</label>
        <input v-model="form.budget_limit" type="number" min="0" step="100" class="input" placeholder="0 = بدون حد" />
      </div>
      <div>
        <label class="label">لون العميل</label>
        <div class="flex gap-2 flex-wrap mt-1">
          <button v-for="c in colors" :key="c" type="button" @click="form.color = c"
                  :style="{ backgroundColor: c }"
                  :class="['w-8 h-8 rounded-lg transition-transform', form.color === c && 'ring-2 ring-offset-1 ring-slate-500 scale-110']">
          </button>
        </div>
      </div>
      <div class="col-span-2">
        <label class="flex items-center gap-2 cursor-pointer">
          <input type="checkbox" v-model="form.show_hours" class="rounded" />
          <span class="text-sm text-slate-700 dark:text-slate-300">إظهار عدد الساعات للعميل</span>
        </label>
      </div>
    </div>

    <!-- Create user account -->
    <div v-if="!client" class="border border-slate-200 dark:border-slate-700 rounded-xl p-4 space-y-3">
      <label class="flex items-center gap-2 cursor-pointer">
        <input type="checkbox" v-model="form.create_user" class="rounded" />
        <span class="text-sm font-medium text-slate-700 dark:text-slate-300">إنشاء حساب دخول للعميل</span>
      </label>
      <div v-if="form.create_user">
        <label class="label">كلمة المرور</label>
        <input v-model="form.password" type="password" class="input" placeholder="كلمة مرور قوية..." minlength="8" />
      </div>
    </div>

    <div>
      <label class="label">ملاحظات</label>
      <textarea v-model="form.notes" class="input min-h-16 resize-none" placeholder="ملاحظات عن العميل..."></textarea>
    </div>

    <div v-if="error" class="bg-red-50 text-red-600 p-3 rounded-xl text-sm">{{ error }}</div>
    <div class="flex gap-3">
      <button type="submit" :disabled="saving" class="btn-primary flex-1">
        {{ saving ? 'جاري الحفظ...' : (client ? 'تحديث' : 'إضافة العميل') }}
      </button>
      <button type="button" @click="$emit('cancel')" class="btn-secondary">إلغاء</button>
    </div>
  </form>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { clientApi } from '@/api'

const props = defineProps({ client: Object })
const emit  = defineEmits(['saved', 'cancel'])
const saving = ref(false)
const error  = ref('')

const colors = ['#6366f1','#8b5cf6','#06b6d4','#10b981','#f59e0b','#ef4444','#ec4899','#14b8a6']

const form = reactive({
  name:         props.client?.name || '',
  email:        props.client?.email || '',
  phone:        props.client?.phone || '',
  company:      props.client?.company || '',
  notes:        props.client?.notes || '',
  budget_limit: props.client?.budget_limit || '',
  color:        props.client?.color || '#6366f1',
  show_hours:   props.client?.show_hours ?? true,
  create_user:  false,
  password:     '',
})

async function submit() {
  saving.value = true; error.value = ''
  try {
    if (props.client) {
      await clientApi.update(props.client.id, form)
    } else {
      await clientApi.store(form)
    }
    emit('saved')
  } catch (e) {
    error.value = e.response?.data?.message || 'حدث خطأ أثناء الحفظ'
  } finally {
    saving.value = false
  }
}
</script>
