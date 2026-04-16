<template>
  <form @submit.prevent="submit" class="space-y-5">

    <!-- ── Row 1: Client + Issue date ───────────────────────────── -->
    <div class="grid grid-cols-2 gap-3">
      <div>
        <label class="label">العميل <span class="text-red-500">*</span></label>
        <select v-model="form.client_id" class="input" required @change="onClientChange">
          <option value="">-- اختر العميل --</option>
          <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }}</option>
        </select>
      </div>
      <div>
        <label class="label">تاريخ الإصدار <span class="text-red-500">*</span></label>
        <input v-model="form.issue_date" type="date" class="input" required />
      </div>
    </div>

    <!-- ── Row 2: Due date + Tax ─────────────────────────────────── -->
    <div class="grid grid-cols-2 gap-3">
      <div>
        <label class="label">تاريخ الاستحقاق</label>
        <input v-model="form.due_date" type="date" class="input" />
      </div>
      <div>
        <label class="label">نسبة الضريبة (%)</label>
        <input v-model="form.tax_rate" type="number" min="0" max="100" step="0.5" class="input" placeholder="0" />
      </div>
    </div>

    <!-- ── Uninvoiced Tasks Picker ──────────────────────────────── -->
    <div v-if="form.client_id" class="border border-slate-200 dark:border-slate-700 rounded-2xl overflow-hidden">

      <!-- Accordion header -->
      <button type="button"
              @click="taskPickerOpen = !taskPickerOpen"
              class="w-full flex items-center justify-between px-4 py-3 bg-slate-50 dark:bg-slate-800
                     text-sm font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-100
                     dark:hover:bg-slate-700 transition-colors">
        <div class="flex items-center gap-2">
          <span>📋 المهام غير المفوترة</span>
          <span v-if="loadingTasks"
                class="text-xs text-slate-400 animate-pulse">جاري التحميل...</span>
          <span v-else-if="uninvoicedTasks.length"
                class="bg-primary-100 dark:bg-primary-900/40 text-primary-700 dark:text-primary-400
                       text-xs px-2 py-0.5 rounded-full font-medium">
            {{ uninvoicedTasks.length }} مهمة
          </span>
          <span v-else class="text-xs text-slate-400">لا توجد مهام متاحة</span>
        </div>
        <span class="transition-transform duration-200" :class="taskPickerOpen ? 'rotate-180' : ''">▼</span>
      </button>

      <!-- Task list -->
      <div v-if="taskPickerOpen" class="divide-y divide-slate-100 dark:divide-slate-700 max-h-64 overflow-y-auto">

        <!-- Empty state -->
        <div v-if="!loadingTasks && uninvoicedTasks.length === 0"
             class="py-6 text-center text-sm text-slate-400">
          جميع مهام هذا العميل مضافة للفواتير أو لا توجد مهام بعد
        </div>

        <!-- Skeleton -->
        <div v-if="loadingTasks" class="p-3 space-y-2">
          <div v-for="i in 3" :key="i" class="flex items-center gap-3 animate-pulse">
            <div class="w-4 h-4 rounded bg-slate-200 dark:bg-slate-700"></div>
            <div class="flex-1 h-4 bg-slate-200 dark:bg-slate-700 rounded w-3/4"></div>
            <div class="w-16 h-4 bg-slate-100 dark:bg-slate-600 rounded"></div>
          </div>
        </div>

        <!-- Task rows -->
        <label v-for="task in uninvoicedTasks" :key="task.id"
               class="flex items-center gap-3 px-4 py-2.5 cursor-pointer
                      hover:bg-primary-50 dark:hover:bg-primary-900/10 transition-colors"
               :class="selectedTaskIds.has(task.id) ? 'bg-primary-50 dark:bg-primary-900/10' : ''">
          <input type="checkbox"
                 :value="task.id"
                 :checked="selectedTaskIds.has(task.id)"
                 @change="toggleTask(task)"
                 class="w-4 h-4 rounded accent-primary-600 flex-shrink-0" />
          <div class="flex-1 min-w-0">
            <p class="text-sm font-medium text-slate-800 dark:text-white truncate">{{ task.title }}</p>
            <div class="flex items-center gap-2 mt-0.5 text-xs text-slate-500">
              <span v-if="task.project" :style="{ color: task.project.color }" class="font-medium">
                {{ task.project.name }}
              </span>
              <span :class="statusColor(task.status)">{{ statusLabel(task.status) }}</span>
            </div>
          </div>
          <div class="text-right flex-shrink-0 text-xs">
            <span v-if="task.total_hours > 0"
                  class="font-semibold text-slate-700 dark:text-slate-300">
              {{ task.total_hours }} س
            </span>
            <span v-else class="text-slate-400">بدون توقيت</span>
            <p v-if="task.hourly_rate > 0" class="text-slate-400">${{ task.hourly_rate }}/س</p>
          </div>
        </label>
      </div>

      <!-- Add selected button -->
      <div v-if="taskPickerOpen && selectedTaskIds.size > 0"
           class="px-4 py-3 bg-primary-50 dark:bg-primary-900/20 border-t border-primary-200 dark:border-primary-800
                  flex items-center justify-between">
        <span class="text-sm text-primary-700 dark:text-primary-400 font-medium">
          {{ selectedTaskIds.size }} مهمة محددة
        </span>
        <button type="button" @click="addSelectedTasks"
                class="btn-primary py-1.5 text-sm">
          ✚ إضافة كبنود
        </button>
      </div>
    </div>

    <!-- ── Invoice Items ─────────────────────────────────────────── -->
    <div>
      <div class="flex items-center justify-between mb-2">
        <label class="label mb-0">بنود الفاتورة</label>
        <button type="button" @click="addBlankItem"
                class="text-xs text-primary-600 hover:underline font-medium">
          + إضافة بند يدوي
        </button>
      </div>

      <div class="space-y-2">
        <!-- Header row -->
        <div v-if="form.items.length"
             class="grid grid-cols-12 gap-2 px-1 text-xs text-slate-400 font-medium">
          <span class="col-span-5">الوصف</span>
          <span class="col-span-2 text-center">ساعات</span>
          <span class="col-span-2 text-center">$/س</span>
          <span class="col-span-2 text-center">الإجمالي</span>
          <span class="col-span-1"></span>
        </div>

        <div v-for="(item, i) in form.items" :key="i"
             class="grid grid-cols-12 gap-2 items-center bg-slate-50 dark:bg-slate-800 rounded-xl p-2">
          <!-- Task badge (if linked) -->
          <div class="col-span-5">
            <div v-if="item._taskName"
                 class="text-xs text-primary-600 dark:text-primary-400 mb-0.5 flex items-center gap-1 truncate">
              <span>🔗</span><span class="truncate">{{ item._taskName }}</span>
            </div>
            <input v-model="item.description" class="input text-sm w-full" placeholder="وصف البند" required />
          </div>
          <input v-model.number="item.hours" type="number" step="0.25" min="0"
                 class="input col-span-2 text-sm text-center" placeholder="0"
                 @input="calcItem(item)" />
          <input v-model.number="item.hourly_rate" type="number" step="1" min="0"
                 class="input col-span-2 text-sm text-center" placeholder="50"
                 @input="calcItem(item)" />
          <div class="col-span-2 text-sm font-semibold text-slate-700 dark:text-slate-300 text-center">
            ${{ itemTotal(item) }}
          </div>
          <button type="button" @click="removeItem(i)"
                  class="col-span-1 text-red-400 hover:text-red-600 text-center leading-none text-lg">
            ✕
          </button>
        </div>

        <div v-if="form.items.length === 0"
             class="text-center py-6 text-sm text-slate-400 border-2 border-dashed border-slate-200
                    dark:border-slate-700 rounded-xl">
          لا توجد بنود. اختر مهام من الأعلى أو اضغط "+ إضافة بند يدوي"
        </div>
      </div>
    </div>

    <!-- ── Totals ─────────────────────────────────────────────────── -->
    <div class="bg-slate-50 dark:bg-slate-800 rounded-xl p-4 space-y-1.5">
      <div class="flex justify-between text-sm text-slate-600 dark:text-slate-400">
        <span>المجموع الفرعي</span>
        <span class="font-medium">${{ subtotal }}</span>
      </div>
      <div v-if="+form.tax_rate > 0"
           class="flex justify-between text-sm text-slate-500">
        <span>الضريبة {{ form.tax_rate }}%</span>
        <span>${{ taxAmount }}</span>
      </div>
      <div class="flex justify-between font-bold text-base border-t border-slate-200 dark:border-slate-600 pt-2 mt-1">
        <span>الإجمالي</span>
        <span class="text-primary-600">${{ total }}</span>
      </div>
    </div>

    <!-- ── Notes ─────────────────────────────────────────────────── -->
    <div>
      <label class="label">ملاحظات</label>
      <textarea v-model="form.notes" class="input min-h-16 resize-none"
                placeholder="ملاحظات إضافية للفاتورة..."></textarea>
    </div>

    <!-- ── Error ──────────────────────────────────────────────────── -->
    <div v-if="error" class="bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400 p-3 rounded-xl text-sm">
      {{ error }}
    </div>

    <!-- ── Actions ────────────────────────────────────────────────── -->
    <div class="flex gap-3">
      <button type="submit" :disabled="saving" class="btn-primary flex-1">
        {{ saving ? 'جاري الحفظ...' : 'إنشاء الفاتورة' }}
      </button>
      <button type="button" @click="$emit('cancel')" class="btn-secondary">إلغاء</button>
    </div>
  </form>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue'
import { invoiceApi, clientApi } from '@/api'
import dayjs from 'dayjs'

const emit   = defineEmits(['saved', 'cancel'])
const saving = ref(false)
const error  = ref('')
const clients = ref([])

// ── Form ────────────────────────────────────────────────────────────
const form = reactive({
  client_id:  '',
  issue_date: dayjs().format('YYYY-MM-DD'),
  due_date:   '',
  tax_rate:   0,
  notes:      '',
  items:      [],
})

// ── Task Picker state ───────────────────────────────────────────────
const taskPickerOpen   = ref(false)
const loadingTasks     = ref(false)
const uninvoicedTasks  = ref([])
const selectedTaskIds  = ref(new Set())

async function onClientChange() {
  // Reset task picker
  uninvoicedTasks.value  = []
  selectedTaskIds.value  = new Set()
  taskPickerOpen.value   = true

  if (!form.client_id) return
  loadingTasks.value = true
  try {
    const { data } = await invoiceApi.uninvoicedTasks(form.client_id)
    uninvoicedTasks.value = data
  } catch (_) {
    uninvoicedTasks.value = []
  } finally {
    loadingTasks.value = false
  }
}

function toggleTask(task) {
  const ids = new Set(selectedTaskIds.value)
  if (ids.has(task.id)) {
    ids.delete(task.id)
  } else {
    ids.add(task.id)
  }
  selectedTaskIds.value = ids
}

/** Convert selected tasks into invoice line items */
function addSelectedTasks() {
  for (const task of uninvoicedTasks.value) {
    if (!selectedTaskIds.value.has(task.id)) continue

    // Don't add duplicates (if admin clicks the button twice)
    if (form.items.some(i => i.task_id === task.id)) continue

    form.items.push({
      task_id:     task.id,
      description: task.title,
      hours:       task.total_hours > 0 ? task.total_hours : 1,
      hourly_rate: task.hourly_rate  > 0 ? task.hourly_rate  : 50,
      _taskName:   task.title,   // internal – shown as badge, stripped on submit
    })
  }

  // Clear selection and collapse picker
  selectedTaskIds.value = new Set()
  taskPickerOpen.value  = false
}

// ── Item helpers ────────────────────────────────────────────────────
function addBlankItem() {
  form.items.push({ description: '', hours: 1, hourly_rate: 50 })
}

function removeItem(i) {
  form.items.splice(i, 1)
}

function calcItem(item) {
  item.total = +((item.hours || 0) * (item.hourly_rate || 0)).toFixed(2)
}

function itemTotal(item) {
  return ((+item.hours || 0) * (+item.hourly_rate || 0)).toFixed(0)
}

// ── Totals ──────────────────────────────────────────────────────────
const subtotal  = computed(() =>
  form.items.reduce((s, i) => s + (+i.hours || 0) * (+i.hourly_rate || 0), 0).toFixed(2)
)
const taxAmount = computed(() =>
  (+subtotal.value * (+form.tax_rate || 0) / 100).toFixed(2)
)
const total = computed(() =>
  (+subtotal.value + +taxAmount.value).toFixed(2)
)

// ── Status helpers ──────────────────────────────────────────────────
function statusLabel(s) {
  return { todo: 'للتنفيذ', in_progress: 'جاري', done: 'منجزة' }[s] || s
}
function statusColor(s) {
  return {
    todo:        'text-slate-500',
    in_progress: 'text-blue-600 dark:text-blue-400',
    done:        'text-emerald-600 dark:text-emerald-400',
  }[s] || 'text-slate-500'
}

// ── Submit ──────────────────────────────────────────────────────────
async function submit() {
  saving.value = true
  error.value  = ''
  try {
    // Strip internal _taskName field before sending
    const payload = {
      ...form,
      items: form.items.map(({ _taskName, ...rest }) => rest),
    }
    await invoiceApi.store(payload)
    emit('saved')
  } catch (e) {
    error.value = e.response?.data?.message || 'حدث خطأ أثناء إنشاء الفاتورة'
  } finally {
    saving.value = false
  }
}

// ── Init ────────────────────────────────────────────────────────────
onMounted(async () => {
  const { data } = await clientApi.list({ per_page: 100 })
  clients.value  = data.data || data
})
</script>
