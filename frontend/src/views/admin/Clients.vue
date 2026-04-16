<template>
  <div class="space-y-4">
    <!-- Header -->
    <div class="flex flex-wrap gap-3 items-center justify-between">
      <input v-model="search" class="input flex-1 max-w-xs" placeholder="🔍 بحث في العملاء..." />
      <button @click="showCreate = true" class="btn-primary">+ عميل جديد</button>
    </div>

    <!-- Loading -->
    <div v-if="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
      <div v-for="i in 6" :key="i" class="card animate-pulse">
        <div class="h-4 bg-slate-200 dark:bg-slate-700 rounded w-1/2 mb-3"></div>
        <div class="h-3 bg-slate-100 dark:bg-slate-600 rounded w-3/4"></div>
      </div>
    </div>

    <!-- Clients Grid -->
    <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
      <div v-for="client in filteredClients" :key="client.id"
           @click="openClient(client)"
           class="card cursor-pointer hover:shadow-md transition-all group border-r-4"
           :style="{ borderRightColor: client.color }">
        <div class="flex items-start justify-between mb-3">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center text-white font-bold text-lg flex-shrink-0"
                 :style="{ backgroundColor: client.color }">
              {{ client.name[0] }}
            </div>
            <div>
              <h3 class="font-bold text-slate-800 dark:text-white text-sm">{{ client.name }}</h3>
              <p class="text-xs text-slate-400">{{ client.company || client.email || '—' }}</p>
            </div>
          </div>
          <div class="opacity-0 group-hover:opacity-100 flex gap-1 transition-opacity" @click.stop>
            <button @click="editClient(client)" class="p-1.5 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg text-slate-500">✏️</button>
            <button @click="deleteClient(client)" class="p-1.5 hover:bg-red-50 rounded-lg text-red-400">🗑️</button>
          </div>
        </div>

        <div class="grid grid-cols-3 gap-2 mt-3">
          <div class="text-center p-2 bg-slate-50 dark:bg-slate-700 rounded-xl">
            <p class="font-bold text-sm text-slate-800 dark:text-white">{{ client.projects_count }}</p>
            <p class="text-xs text-slate-400">مشروع</p>
          </div>
          <div class="text-center p-2 bg-slate-50 dark:bg-slate-700 rounded-xl">
            <p class="font-bold text-sm text-slate-800 dark:text-white">{{ client.tasks_count }}</p>
            <p class="text-xs text-slate-400">مهمة</p>
          </div>
          <div class="text-center p-2 bg-slate-50 dark:bg-slate-700 rounded-xl">
            <p class="font-bold text-sm text-slate-800 dark:text-white">${{ Math.round(client.total_invoiced || 0) }}</p>
            <p class="text-xs text-slate-400">إجمالي</p>
          </div>
        </div>

        <!-- Budget alert -->
        <div v-if="client.budget_limit > 0" class="mt-3">
          <div class="flex justify-between text-xs mb-1">
            <span class="text-slate-400">الميزانية</span>
            <span :class="budgetPercent(client) >= 100 ? 'text-red-500' : 'text-slate-500'">
              {{ budgetPercent(client) }}%
            </span>
          </div>
          <div class="w-full h-1.5 bg-slate-200 dark:bg-slate-600 rounded-full">
            <div :style="{ width: Math.min(budgetPercent(client), 100) + '%', backgroundColor: client.color }"
                 class="h-1.5 rounded-full transition-all"></div>
          </div>
        </div>
      </div>

      <!-- Empty State -->
      <div v-if="filteredClients.length === 0" class="col-span-full text-center py-16 text-slate-400">
        <span class="text-5xl block mb-3">👥</span>
        <p>لا يوجد عملاء. ابدأ بإضافة أول عميل!</p>
      </div>
    </div>

    <!-- Client Detail Panel -->
    <Modal v-model="showDetail" :title="selectedClient?.name || ''" size="lg">
      <ClientDetail v-if="selectedClient" :client-id="selectedClient.id" @close="showDetail = false" />
    </Modal>

    <!-- Create/Edit Modal -->
    <Modal v-model="showCreate" :title="editingClient ? 'تعديل العميل' : 'عميل جديد'">
      <ClientForm :client="editingClient" @saved="onClientSaved" @cancel="closeModal" />
    </Modal>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { clientApi } from '@/api'
import Modal from '@/components/ui/Modal.vue'
import ClientForm from '@/components/ui/ClientForm.vue'
import ClientDetail from '@/components/ui/ClientDetail.vue'

const clients       = ref([])
const loading       = ref(false)
const search        = ref('')
const showCreate    = ref(false)
const showDetail    = ref(false)
const editingClient = ref(null)
const selectedClient = ref(null)

const filteredClients = computed(() => {
  if (!search.value) return clients.value
  const q = search.value.toLowerCase()
  return clients.value.filter(c =>
    c.name.toLowerCase().includes(q) ||
    c.company?.toLowerCase().includes(q) ||
    c.email?.toLowerCase().includes(q)
  )
})

function budgetPercent(client) {
  if (!client.budget_limit) return 0
  return Math.round(((client.total_invoiced || 0) / client.budget_limit) * 100)
}

function openClient(client) {
  selectedClient.value = client
  showDetail.value = true
}

function editClient(client) {
  editingClient.value = client
  showCreate.value = true
}

async function deleteClient(client) {
  if (!confirm(`حذف العميل "${client.name}"؟`)) return
  await clientApi.delete(client.id)
  clients.value = clients.value.filter(c => c.id !== client.id)
}

function closeModal() {
  showCreate.value = false
  editingClient.value = null
}

async function onClientSaved() {
  closeModal()
  await loadClients()
}

async function loadClients() {
  loading.value = true
  try {
    const { data } = await clientApi.list()
    clients.value = data.data || data
  } finally {
    loading.value = false
  }
}

onMounted(loadClients)
</script>
