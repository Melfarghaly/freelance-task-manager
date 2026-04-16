<template>
  <div class="space-y-4">
    <!-- Header -->
    <div class="flex flex-wrap gap-3 items-center justify-between">
      <div class="flex gap-2">
        <button v-for="s in statuses" :key="s.key" @click="filters.status = s.key"
                :class="['badge cursor-pointer transition-colors', filters.status === s.key ? s.activeClass : 'bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300']">
          {{ s.label }}
        </button>
      </div>
      <button @click="showCreate = true" class="btn-primary">+ فاتورة جديدة</button>
    </div>

    <!-- Stats Strip -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
      <div v-for="s in invoiceStats" :key="s.label" class="card text-center">
        <p class="text-xs text-slate-500">{{ s.label }}</p>
        <p class="text-lg font-bold text-slate-800 dark:text-white">{{ s.value }}</p>
      </div>
    </div>

    <!-- Invoices List -->
    <div class="card overflow-hidden p-0">
      <div class="overflow-x-auto">
        <table class="w-full">
          <thead class="bg-slate-50 dark:bg-slate-700">
            <tr>
              <th class="px-4 py-3 text-right text-xs font-medium text-slate-500">#</th>
              <th class="px-4 py-3 text-right text-xs font-medium text-slate-500">العميل</th>
              <th class="px-4 py-3 text-right text-xs font-medium text-slate-500">المبلغ</th>
              <th class="px-4 py-3 text-right text-xs font-medium text-slate-500">الحالة</th>
              <th class="px-4 py-3 text-right text-xs font-medium text-slate-500">التاريخ</th>
              <th class="px-4 py-3 text-right text-xs font-medium text-slate-500">الإجراء</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
            <tr v-for="inv in invoices" :key="inv.id" class="hover:bg-slate-50 dark:hover:bg-slate-700/50 cursor-pointer"
                @click="$router.push(`/invoices/${inv.id}`)">
              <td class="px-4 py-3 text-sm font-mono text-slate-600 dark:text-slate-400">{{ inv.invoice_number }}</td>
              <td class="px-4 py-3">
                <div class="flex items-center gap-2">
                  <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: inv.client?.color }"></span>
                  <span class="text-sm font-medium">{{ inv.client?.name }}</span>
                </div>
              </td>
              <td class="px-4 py-3 text-sm font-semibold text-slate-800 dark:text-white">{{ formatCurrency(inv.total) }}</td>
              <td class="px-4 py-3">
                <span :class="statusBadge(inv.status)">{{ statusLabel(inv.status) }}</span>
              </td>
              <td class="px-4 py-3 text-sm text-slate-500">{{ formatDate(inv.issue_date) }}</td>
              <td class="px-4 py-3" @click.stop>
                <div class="flex gap-2">
                  <button v-if="inv.status === 'draft'" @click="updateStatus(inv, 'sent')" class="text-xs btn-secondary py-1">إرسال</button>
                  <button v-if="inv.status === 'sent'" @click="updateStatus(inv, 'paid')" class="text-xs btn-success py-1">تحصيل</button>
                </div>
              </td>
            </tr>
            <tr v-if="invoices.length === 0">
              <td colspan="6" class="py-12 text-center text-slate-400">لا توجد فواتير</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Create Invoice Modal -->
  <Modal v-model="showCreate" title="فاتورة جديدة" size="lg">
    <InvoiceForm @saved="onInvoiceSaved" @cancel="showCreate = false" />
  </Modal>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue'
import { invoiceApi } from '@/api'
import Modal from '@/components/ui/Modal.vue'
import InvoiceForm from '@/components/ui/InvoiceForm.vue'
import dayjs from 'dayjs'

const loading    = ref(false)
const showCreate = ref(false)
const invoices   = ref([])
const filters    = reactive({ status: '' })

const statuses = [
  { key: '',          label: 'الكل',      activeClass: 'bg-primary-600 text-white' },
  { key: 'draft',     label: 'مسودة',     activeClass: 'bg-slate-600 text-white' },
  { key: 'sent',      label: 'مرسلة',     activeClass: 'bg-amber-500 text-white' },
  { key: 'paid',      label: 'مدفوعة',    activeClass: 'bg-emerald-600 text-white' },
]

const invoiceStats = computed(() => [
  { label: 'الكل', value: invoices.value.length },
  { label: 'مرسلة', value: invoices.value.filter(i => i.status === 'sent').length },
  { label: 'مدفوعة', value: invoices.value.filter(i => i.status === 'paid').length },
  { label: 'إجمالي مدفوع', value: '$' + invoices.value.filter(i => i.status === 'paid').reduce((s, i) => s + +i.total, 0).toLocaleString() },
])

function formatCurrency(v) { return '$' + (+v || 0).toLocaleString() }
function formatDate(d) { return dayjs(d).format('DD/MM/YYYY') }
function statusLabel(s) { return { draft: 'مسودة', sent: 'مرسلة', paid: 'مدفوعة', cancelled: 'ملغاة' }[s] || s }
function statusBadge(s) {
  return { draft: 'badge bg-slate-100 text-slate-700', sent: 'badge bg-amber-100 text-amber-700', paid: 'badge bg-emerald-100 text-emerald-700', cancelled: 'badge bg-red-100 text-red-700' }[s] || 'badge'
}

async function updateStatus(inv, status) {
  await invoiceApi.update(inv.id, { status })
  inv.status = status
}

function onInvoiceSaved() {
  showCreate.value = false
  loadInvoices()
}

async function loadInvoices() {
  loading.value = true
  try {
    const { data } = await invoiceApi.list(filters)
    invoices.value = data.data || data
  } finally {
    loading.value = false
  }
}

watch(filters, loadInvoices, { deep: true })
onMounted(loadInvoices)
</script>
