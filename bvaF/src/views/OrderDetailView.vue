<script setup>
import MainLayout from '@/components/layout/MainLayout.vue'
import { ref, onMounted, computed, onUnmounted } from 'vue'
import { useOrdersStore } from '@/stores/orders'
import { useAuthStore } from '@/stores/auth'
import { useServicesStore } from '@/stores/services'
import { useRoute, useRouter } from 'vue-router'
import api from '@/services/api'

const ordersStore = useOrdersStore()
const auth = useAuthStore()
const servicesStore = useServicesStore()
const route = useRoute()
const router = useRouter()

const orderId = route.params.id
const loading = ref(true)
const editing = ref(false)
const saving = ref(false)
const editError = ref('')
const now = ref(Date.now())
let ticker = null

const editForm = ref({
  payment_status: '',
  deposit_amount: null,
  notes: '',
  service_id: null,
})

onMounted(async () => {
  // Accountant cannot view order details
  if (auth.role === 'accountant') {
    router.replace('/orders')
    return
  }
  await ordersStore.fetchOrder(orderId)
  await servicesStore.fetchServices()
  loading.value = false

  // Start live countdown ticker
  ticker = setInterval(() => {
    now.value = Date.now()
  }, 1000)
})

onUnmounted(() => {
  if (ticker) clearInterval(ticker)
})

const order = computed(() => ordersStore.currentOrder || {})

const canAlwaysEdit = computed(() => {
  return auth.role === 'admin' || (auth.role === 'agent' && auth.user?.can_edit_after_lock)
})

const isLocked = computed(() => {
  if (canAlwaysEdit.value) return false
  if (!order.value.locked_at) return false
  return now.value > new Date(order.value.locked_at).getTime()
})

const remainingTime = computed(() => {
  if (canAlwaysEdit.value) return null
  if (!order.value.locked_at) return ''
  const diff = new Date(order.value.locked_at).getTime() - now.value
  if (diff <= 0) return '00:00'
  const mins = Math.floor(diff / 60000)
  const secs = Math.floor((diff % 60000) / 1000)
  return `${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`
})

const startEdit = () => {
  editForm.value = {
    payment_status: order.value.payment_status || 'no_payment',
    deposit_amount: order.value.deposit_amount || null,
    notes: order.value.notes || '',
    service_id: order.value.service_id || order.value.service?.id || null,
  }
  editError.value = ''
  editing.value = true
}

const cancelEdit = () => {
  editing.value = false
  editError.value = ''
}

const saveEdit = async () => {
  try {
    saving.value = true
    editError.value = ''
    await ordersStore.updateOrder(order.value.id, editForm.value)
    editing.value = false
  } catch (err) {
    editError.value = err?.response?.data?.message || 'Failed to save changes.'
  } finally {
    saving.value = false
  }
}

const deleteOrder = async () => {
  if (!confirm('Are you sure you want to delete this order?')) return
  try {
    await ordersStore.deleteOrder(order.value.id)
    router.push('/orders')
  } catch (err) {
    alert('Failed to delete order.')
  }
}

const downloadReceipt = async () => {
  try {
    const response = await api.get(`/orders/${orderId}/receipt`, { responseType: 'blob' })
    const url = window.URL.createObjectURL(new Blob([response.data]))
    const link = document.createElement('a')
    link.href = url
    link.setAttribute('download', `receipt-${order.value.id}.pdf`)
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
    window.URL.revokeObjectURL(url)
  } catch (e) {
    alert('Failed to download receipt.')
  }
}

const formatCurrency = (amount) => {
  return Math.round(amount || 0) + ' DZD'
}

const getStatusClass = (status) => {
  const map = {
    paid: 'bg-green-500/10 text-green-400 border border-green-500/20',
    deposit: 'bg-amber-500/10 text-amber-400 border border-amber-500/20',
    no_payment: 'bg-gray-500/10 text-gray-300 border border-gray-500/20',
    canceled: 'bg-red-500/10 text-red-400 border border-red-500/20'
  }
  return map[status] || map.no_payment
}
</script>

<template>
  <MainLayout>
    <div v-if="loading" class="flex items-center justify-center h-64">
      <div class="text-gray-400">Loading order...</div>
    </div>
    <div v-else class="space-y-6">
      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
          <div class="flex items-center gap-3">
            <button @click="$router.back()" class="text-sm text-gray-400 hover:text-[var(--color-text-primary)] transition-colors">← Back</button>
            <h2 class="page-title">Order Details #{{ order.id }}</h2>
            <span class="badge uppercase" :class="getStatusClass(order.payment_status)">
              {{ order.payment_status === 'no_payment' ? 'PENDING' : (order.payment_status || '').toUpperCase() }}
            </span>
          </div>
          <p class="page-subtitle mt-1 ml-8">Created by {{ order.agent?.name }} on {{ new Date(order.created_at).toLocaleString() }}</p>
        </div>
        <div class="flex items-center gap-3 flex-wrap">
          <!-- Lock status badge -->
          <div v-if="canAlwaysEdit" class="bg-green-500/10 text-green-400 px-3 py-1.5 rounded-lg text-sm border border-green-500/20 flex items-center gap-1.5">Always editable
          </div>
          <template v-else>
            <div v-if="!isLocked" class="bg-green-500/10 text-green-400 px-3 py-1.5 rounded-lg text-sm border border-green-500/20 flex items-center gap-1.5 font-mono"><span>{{ remainingTime }}</span>
            </div>
            <div v-else class="bg-red-500/10 text-red-400 px-3 py-1.5 rounded-lg text-sm border border-red-500/20 flex items-center gap-1.5">Locked
            </div>
          </template>

          <!-- Action buttons -->
          <button v-if="!isLocked && !editing" @click="startEdit" class="btn-primary px-4 py-2 text-sm flex items-center gap-1.5">Edit
          </button>
          <button v-if="auth.role === 'admin'" @click="deleteOrder" class="btn-danger px-4 py-2 text-sm flex items-center gap-1.5">Delete
          </button>
          <button @click="downloadReceipt" class="btn-secondary flex items-center gap-2 text-sm">Download PDF</button>
        </div>
      </div>

      <!-- Edit form (inline overlay) -->
      <div v-if="editing" class="card-base border-[var(--color-primary)]/30 space-y-4">
        <div class="flex items-center justify-between border-b border-white/5 pb-3">
          <h3 class="text-sm font-bold text-[var(--color-primary)] uppercase tracking-wider">Editing Order</h3>
          <button @click="cancelEdit" class="text-gray-400 hover:text-white text-sm">Cancel</button>
        </div>
        <p v-if="editError" class="text-red-400 text-sm bg-red-400/10 border border-red-400/20 rounded px-3 py-2">{{ editError }}</p>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="form-label">Service</label>
            <select v-model="editForm.service_id" class="input-base">
              <option v-for="s in servicesStore.services" :key="s.id" :value="s.id">{{ s.name }} — {{ Math.round(s.price || 0) }} DZD</option>
            </select>
          </div>
          <div>
            <label class="form-label">Payment Status</label>
            <select v-model="editForm.payment_status" class="input-base">
              <option value="paid">Paid</option>
              <option value="deposit">Deposit</option>
              <option value="no_payment">No Payment</option>
              <option value="canceled">Canceled</option>
            </select>
          </div>
          <div v-if="editForm.payment_status === 'deposit'">
            <label class="form-label">Deposit Amount</label>
            <input type="number" v-model="editForm.deposit_amount" class="input-base" min="0" />
          </div>
          <div class="md:col-span-2">
            <label class="form-label">Notes</label>
            <textarea v-model="editForm.notes" rows="2" class="input-base resize-none"></textarea>
          </div>
        </div>
        <div class="flex justify-end gap-3 pt-2">
          <button @click="cancelEdit" class="btn-secondary px-4 py-2 text-sm">Cancel</button>
          <button @click="saveEdit" :disabled="saving" class="btn-primary px-6 py-2 text-sm">
            {{ saving ? 'Saving...' : 'Save Changes' }}
          </button>
        </div>
      </div>

      <!-- Content -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main details -->
        <div class="lg:col-span-2 space-y-6">
          <div class="card-base p-0 overflow-hidden">
            <div class="p-4 border-b border-white/5 bg-white/[0.02]">
              <h3 class="text-sm font-bold text-[var(--color-text-primary)] uppercase tracking-wider">Applicants ({{ order.order_members?.length || 0 }})</h3>
            </div>
            <div class="p-6 space-y-4">
              <div v-for="(member, idx) in order.order_members" :key="idx" class="p-4 rounded-lg border border-white/5 bg-white/[0.02] flex items-start gap-4">
                <div class="w-10 h-10 rounded-full bg-[var(--color-surface-2)] flex items-center justify-center text-[var(--color-primary)] font-bold text-lg shrink-0">
                  {{ member.first_name?.charAt(0) }}
                </div>
                <div class="flex-1">
                  <div class="flex justify-between">
                    <h4 class="text-[var(--color-text-primary)] font-bold">{{ member.first_name }} {{ member.last_name }}</h4>
                    <span v-if="member.is_main" class="text-[10px] uppercase tracking-wider bg-[var(--color-primary)]/10 text-[var(--color-primary)] px-2 py-0.5 rounded">Main Applicant</span>
                  </div>
                  <div class="mt-2 grid grid-cols-2 gap-4 text-sm text-[var(--color-text-secondary)]">
                    <div v-if="member.phone">Phone: <span class="text-[var(--color-text-primary)]">{{ member.phone }}</span></div>
                    <div v-if="member.passport_number">Passport: <span class="text-[var(--color-text-primary)]">{{ member.passport_number }}</span></div>
                    <div v-if="member.passport_expiry">Expiry: <span class="text-[var(--color-text-primary)]">{{ new Date(member.passport_expiry).toLocaleDateString() }}</span></div>
                    <div v-if="member.passport_wilaya">Place of Extraction: <span class="text-[var(--color-text-primary)]">{{ member.passport_wilaya }}</span></div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Sidebar details -->
        <div class="space-y-6">
          <div class="card-base">
            <h3 class="text-sm font-bold text-[var(--color-text-primary)] uppercase tracking-wider mb-4 border-b border-white/5 pb-2">Service Overview</h3>
            <div class="space-y-4">
              <div>
                <p class="text-xs text-[var(--color-text-secondary)] uppercase">Visa Line</p>
                <p class="text-[var(--color-text-primary)] font-medium flex items-center mt-1">
                  <span class="w-2 h-2 rounded-full bg-blue-500 mr-2 inline-block"></span>
                  {{ order.service?.name }}
                </p>
              </div>
              <div>
                <p class="text-xs text-[var(--color-text-secondary)] uppercase">Total Amount</p>
                <p class="text-2xl font-bold text-[var(--color-primary)] mt-1">{{ formatCurrency(order.total_amount) }}</p>
              </div>
              <div v-if="order.payment_status === 'deposit' && order.deposit_amount">
                <p class="text-xs text-[var(--color-text-secondary)] uppercase">Deposit Paid</p>
                <p class="text-lg font-semibold text-amber-400 mt-1">{{ formatCurrency(order.deposit_amount) }}</p>
              </div>
            </div>
          </div>

          <div class="card-base">
            <h3 class="text-sm font-bold text-[var(--color-text-primary)] uppercase tracking-wider mb-4 border-b border-white/5 pb-2">Internal Notes</h3>
            <p class="text-sm text-[var(--color-text-secondary)]">{{ order.notes || 'No notes provided.' }}</p>
          </div>
        </div>
      </div>
    </div>
  </MainLayout>
</template>
