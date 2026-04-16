<template>
  <div v-if="invoice" class="max-w-3xl mx-auto space-y-4">
    <!-- Header -->
    <div class="flex items-center justify-between">
      <router-link to="/invoices" class="flex items-center gap-2 text-sm text-primary-600 hover:underline">← الفواتير</router-link>
      <div class="flex gap-2">
        <button v-if="invoice.status === 'draft'" @click="updateStatus('sent')" class="btn-primary text-sm">إرسال الفاتورة</button>
        <button v-if="invoice.status === 'sent'" @click="updateStatus('paid')" class="btn-success text-sm">تحصيل المدفوعات</button>
        <button @click="printInvoice" class="btn-secondary text-sm">🖨️ طباعة</button>
      </div>
    </div>

    <!-- Invoice Card -->
    <div id="print-area" class="card space-y-6">
      <!-- Invoice Header -->
      <div class="flex items-start justify-between">
        <div>
          <div class="w-12 h-12 bg-primary-600 rounded-xl flex items-center justify-center text-white text-2xl mb-3">✅</div>
          <h1 class="text-2xl font-bold text-slate-800 dark:text-white">فاتورة</h1>
          <p class="text-slate-500 font-mono">{{ invoice.invoice_number }}</p>
        </div>
        <div class="text-left space-y-1">
          <span :class="statusBadge(invoice.status)" class="text-sm px-3 py-1 rounded-full">{{ statusLabel(invoice.status) }}</span>
          <p class="text-sm text-slate-500 mt-2">تاريخ الإصدار: {{ formatDate(invoice.issue_date) }}</p>
          <p v-if="invoice.due_date" class="text-sm text-slate-500">تاريخ الاستحقاق: {{ formatDate(invoice.due_date) }}</p>
        </div>
      </div>

      <!-- Client Info -->
      <div class="bg-slate-50 dark:bg-slate-700 rounded-2xl p-4">
        <p class="text-xs text-slate-400 mb-1">صادر إلى</p>
        <p class="font-bold text-lg">{{ invoice.client?.name }}</p>
        <p v-if="invoice.client?.company" class="text-slate-500 text-sm">{{ invoice.client.company }}</p>
        <p v-if="invoice.client?.email" class="text-slate-500 text-sm">{{ invoice.client.email }}</p>
      </div>

      <!-- Items Table -->
      <div class="overflow-x-auto">
        <table class="w-full">
          <thead>
            <tr class="border-b-2 border-slate-200 dark:border-slate-700">
              <th class="pb-3 text-right text-sm font-semibold text-slate-600 dark:text-slate-400">البند</th>
              <th class="pb-3 text-center text-sm font-semibold text-slate-600 dark:text-slate-400 w-20">الساعات</th>
              <th class="pb-3 text-center text-sm font-semibold text-slate-600 dark:text-slate-400 w-24">السعر/س</th>
              <th class="pb-3 text-left text-sm font-semibold text-slate-600 dark:text-slate-400 w-24">الإجمالي</th>
              <th class="pb-3 w-8"></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in invoice.items" :key="item.id" class="border-b border-slate-100 dark:border-slate-700">
              <td class="py-3 pr-0">
                <div v-if="editingItem?.id !== item.id" @click="startEditItem(item)" class="cursor-pointer hover:text-primary-600">
                  <p class="font-medium text-sm">{{ item.description }}</p>
                  <p v-if="item.task" class="text-xs text-slate-400">{{ item.task.title }}</p>
                </div>
                <input v-else v-model="editingItem.description" class="input text-sm" @blur="saveItem" />
              </td>
              <td class="py-3 text-center">
                <input v-if="editingItem?.id === item.id" v-model="editingItem.hours" type="number" step="0.25" class="input text-sm text-center w-16" @blur="saveItem" />
                <span v-else @click="startEditItem(item)" class="cursor-pointer text-sm hover:text-primary-600">{{ item.hours }}</span>
              </td>
              <td class="py-3 text-center">
                <input v-if="editingItem?.id === item.id" v-model="editingItem.hourly_rate" type="number" class="input text-sm text-center w-20" @blur="saveItem" />
                <span v-else @click="startEditItem(item)" class="cursor-pointer text-sm hover:text-primary-600">${{ item.hourly_rate }}</span>
              </td>
              <td class="py-3 text-left font-semibold text-sm">${{ item.total }}</td>
              <td class="py-3 text-center">
                <button v-if="invoice.status === 'draft'" @click="removeItem(item.id)" class="text-red-400 hover:text-red-600 text-xs">✕</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Add Item (Draft only) -->
      <div v-if="invoice.status === 'draft'" class="flex gap-3">
        <div class="flex gap-2 flex-1">
          <input v-model="newItem.description" class="input flex-1 text-sm" placeholder="وصف البند..." />
          <input v-model="newItem.hours" type="number" step="0.25" class="input w-20 text-sm text-center" placeholder="ساعات" />
          <input v-model="newItem.hourly_rate" type="number" class="input w-24 text-sm text-center" placeholder="$/س" />
        </div>
        <button @click="addNewItem" class="btn-primary text-sm px-4">+ إضافة</button>
      </div>

      <!-- Totals -->
      <div class="flex justify-end">
        <div class="w-64 space-y-2">
          <div class="flex justify-between text-sm"><span class="text-slate-500">المجموع الفرعي</span><span>${{ invoice.subtotal }}</span></div>
          <div v-if="invoice.tax_rate > 0" class="flex justify-between text-sm text-slate-500">
            <span>الضريبة {{ invoice.tax_rate }}%</span><span>${{ invoice.tax_amount }}</span>
          </div>
          <div class="flex justify-between font-bold text-lg border-t border-slate-200 dark:border-slate-700 pt-2">
            <span>الإجمالي</span>
            <span class="text-primary-600">${{ invoice.total }}</span>
          </div>
        </div>
      </div>

      <div v-if="invoice.notes" class="text-sm text-slate-500 border-t border-slate-200 dark:border-slate-700 pt-4">
        <p class="font-medium mb-1">ملاحظات:</p>
        {{ invoice.notes }}
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { invoiceApi } from '@/api'
import dayjs from 'dayjs'

const route    = useRoute()
const router   = useRouter()
const invoice  = ref(null)
const editingItem = ref(null)
const newItem = reactive({ description: '', hours: 1, hourly_rate: 50 })

function formatDate(d) { return dayjs(d).format('DD/MM/YYYY') }
function statusLabel(s) { return { draft: 'مسودة', sent: 'مرسلة', paid: 'مدفوعة' }[s] || s }
function statusBadge(s) {
  return { draft: 'bg-slate-100 text-slate-700', sent: 'bg-amber-100 text-amber-700', paid: 'bg-emerald-100 text-emerald-700' }[s] || ''
}

function startEditItem(item) {
  if (invoice.value?.status !== 'draft') return
  editingItem.value = { ...item }
}

async function saveItem() {
  if (!editingItem.value) return
  const { data } = await invoiceApi.updateItem(invoice.value.id, editingItem.value.id, {
    description: editingItem.value.description,
    hours: editingItem.value.hours,
    hourly_rate: editingItem.value.hourly_rate,
  })
  invoice.value = data
  editingItem.value = null
}

async function removeItem(itemId) {
  const { data } = await invoiceApi.removeItem(invoice.value.id, itemId)
  invoice.value = data
}

async function addNewItem() {
  if (!newItem.description) return
  const { data } = await invoiceApi.addItem(invoice.value.id, { ...newItem })
  invoice.value = data
  Object.assign(newItem, { description: '', hours: 1, hourly_rate: 50 })
}

async function updateStatus(status) {
  await invoiceApi.update(invoice.value.id, { status })
  invoice.value.status = status
}

function printInvoice() { window.print() }

onMounted(async () => {
  const { data } = await invoiceApi.show(route.params.id)
  invoice.value = data
})
</script>
