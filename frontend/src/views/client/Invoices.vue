<template>
  <div class="space-y-4">
    <h2 class="text-xl font-bold text-slate-800 dark:text-white">فواتيري</h2>

    <div v-if="loading" class="space-y-3">
      <div v-for="i in 3" :key="i" class="card animate-pulse h-24"></div>
    </div>

    <div v-else class="space-y-3">
      <div v-for="inv in invoices" :key="inv.id"
           @click="openInvoice(inv)"
           class="card cursor-pointer hover:shadow-md transition-all active:scale-[0.98]">
        <div class="flex items-start justify-between gap-3">
          <div class="flex-1 min-w-0">
            <p class="font-bold text-slate-800 dark:text-white font-mono">{{ inv.invoice_number }}</p>
            <p class="text-xs text-slate-400 mt-1">📅 {{ formatDate(inv.issue_date) }}</p>
            <p v-if="inv.due_date" class="text-xs text-slate-400">
              آخر موعد: {{ formatDate(inv.due_date) }}
            </p>
          </div>
          <div class="text-left flex-shrink-0">
            <p class="text-xl font-bold text-slate-800 dark:text-white">${{ inv.total }}</p>
            <span :class="statusBadge(inv.status)" class="text-xs px-2 py-0.5 rounded-full">
              {{ statusLabel(inv.status) }}
            </span>
          </div>
        </div>

        <div class="mt-3 pt-3 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between text-xs text-slate-400">
          <span>{{ inv.items_count }} بند</span>
          <span v-if="inv.tax_rate > 0">الضريبة: {{ inv.tax_rate }}%</span>
        </div>
      </div>

      <div v-if="!invoices.length" class="text-center py-16 text-slate-400">
        <span class="text-5xl block mb-3">🧾</span>
        <p>لا توجد فواتير بعد</p>
      </div>
    </div>

    <!-- Invoice Detail Modal -->
    <Teleport to="body">
      <Transition name="fade">
        <div v-if="selectedInvoice" class="fixed inset-0 bg-black/60 z-50 flex items-end">
          <Transition name="slide-up">
            <div class="bg-white dark:bg-slate-800 w-full rounded-t-3xl max-h-[90vh] overflow-y-auto">
              <div class="sticky top-0 bg-white dark:bg-slate-800 flex items-center justify-between p-4 border-b border-slate-200 dark:border-slate-700">
                <h3 class="font-bold">{{ selectedInvoice.invoice_number }}</h3>
                <button @click="selectedInvoice = null" class="p-2 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-xl text-slate-500">✕</button>
              </div>
              <div class="p-4 space-y-4">
                <!-- Status -->
                <div class="flex items-center justify-between">
                  <span :class="statusBadge(selectedInvoice.status)" class="text-sm px-3 py-1 rounded-full">
                    {{ statusLabel(selectedInvoice.status) }}
                  </span>
                  <p class="text-sm text-slate-500">{{ formatDate(selectedInvoice.issue_date) }}</p>
                </div>

                <!-- Items -->
                <div class="space-y-2">
                  <div v-for="item in selectedInvoice.items" :key="item.id"
                       class="flex items-start justify-between p-3 bg-slate-50 dark:bg-slate-700 rounded-xl">
                    <div class="flex-1">
                      <p class="font-medium text-sm">{{ item.description }}</p>
                      <p v-if="item.hours && item.hourly_rate" class="text-xs text-slate-400 mt-0.5">
                        {{ item.hours }} ساعة × ${{ item.hourly_rate }}
                      </p>
                    </div>
                    <p class="font-semibold text-sm">${{ item.total }}</p>
                  </div>
                </div>

                <!-- Totals -->
                <div class="bg-slate-50 dark:bg-slate-700 rounded-xl p-4 space-y-2">
                  <div class="flex justify-between text-sm"><span class="text-slate-500">المجموع</span><span>${{ selectedInvoice.subtotal }}</span></div>
                  <div v-if="selectedInvoice.tax_rate > 0" class="flex justify-between text-sm text-slate-400">
                    <span>الضريبة {{ selectedInvoice.tax_rate }}%</span>
                    <span>${{ selectedInvoice.tax_amount }}</span>
                  </div>
                  <div class="flex justify-between font-bold text-lg border-t border-slate-200 dark:border-slate-600 pt-2">
                    <span>الإجمالي</span>
                    <span class="text-primary-600">${{ selectedInvoice.total }}</span>
                  </div>
                </div>

                <div v-if="selectedInvoice.notes" class="text-sm text-slate-500 p-3 bg-amber-50 dark:bg-amber-900/20 rounded-xl">
                  <p class="font-medium text-slate-700 dark:text-slate-300 mb-1">ملاحظات:</p>
                  {{ selectedInvoice.notes }}
                </div>
              </div>
            </div>
          </Transition>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { clientInvoiceApi } from '@/api'
import dayjs from 'dayjs'

const invoices       = ref([])
const loading        = ref(false)
const selectedInvoice = ref(null)

function formatDate(d) { return dayjs(d).format('DD/MM/YYYY') }
function statusLabel(s){ return { sent: 'مرسلة', paid: 'مدفوعة', draft: 'مسودة' }[s] || s }
function statusBadge(s){ return { sent: 'bg-amber-100 text-amber-700', paid: 'bg-emerald-100 text-emerald-700', draft: 'bg-slate-100 text-slate-600' }[s] || '' }

async function openInvoice(inv) {
  const { data } = await clientInvoiceApi.show(inv.id)
  selectedInvoice.value = data
}

onMounted(async () => {
  loading.value = true
  try {
    const { data } = await clientInvoiceApi.list()
    invoices.value = data.data || data
  } finally { loading.value = false }
})
</script>
