<script setup>
import { useI18n } from '@/composables/useI18n'
import MainLayout from '@/components/layout/MainLayout.vue'
import { ref, onMounted, computed, onUnmounted, watch } from 'vue'
import { useOrdersStore } from '@/stores/orders'
import { useAuthStore } from '@/stores/auth'
import { useServicesStore } from '@/stores/services'
import { useRoute, useRouter } from 'vue-router'
import api from '@/services/api'
import { getSubServices, getSelectedSubServices, sumSubServices } from '@/constants/subServices'

const ordersStore = useOrdersStore()
const auth = useAuthStore()
const servicesStore = useServicesStore()
const route = useRoute()
const router = useRouter()
const { locale, t } = useI18n()

const orderId = route.params.id
const loading = ref(true)
const editing = ref(false)
const saving = ref(false)
const editError = ref('')
const now = ref(Date.now())
let ticker = null

const countries = [
  { code: 'france', flag: '/assets/flags/france.png' },
  { code: 'italie', flag: '/assets/flags/italy.png' },
  { code: 'espagne', flag: '/assets/flags/spain.png' },
  { code: 'hollande', flag: '/assets/flags/holland.png' },
  { code: 'allemagne', flag: '/assets/flags/germany.png' },
  { code: 'belgique', flag: '/assets/flags/belgium.png' },
  { code: 'portugal', flag: '/assets/flags/portugal.png' },
  { code: 'malte', flag: '/assets/flags/malta.png' },
  { code: 'hongrie', flag: '/assets/flags/hangary.png' },
  { code: 'grÃ¨ce', flag: '/assets/flags/greece.png' },
  { code: 'suisse', flag: '/assets/flags/swizeralnd.png' },
  { code: 'uk', flag: '/assets/flags/uk.png' },
  { code: 'canada', flag: '/assets/flags/canada.png' },
  { code: 'usa', flag: '/assets/flags/usa.png' },
  { code: 'china', flag: '/assets/flags/china.png' },
  { code: 'malaysia', flag: '/assets/flags/malaysia.png' },
  { code: 'autriche', flag: '/assets/flags/austria.png' },
  { code: 'azerbaÃ¯djan', flag: '/assets/flags/azerbaijan.png' },
  { code: 'croatie', flag: '/assets/flags/croatia.png' },
  { code: 'tchÃ©quie', flag: '/assets/flags/czech.png' },
  { code: 'danemark', flag: '/assets/flags/denmark.png' },
  { code: 'Ã©gypte', flag: '/assets/flags/egypt.png' },
  { code: 'finlande', flag: '/assets/flags/finland.png' },
  { code: 'inde', flag: '/assets/flags/india.png' },
  { code: 'indonÃ©sie', flag: '/assets/flags/indonesia.png' },
  { code: 'iran', flag: '/assets/flags/iran.png' },
  { code: 'japon', flag: '/assets/flags/japan.png' },
  { code: 'qatar', flag: '/assets/flags/qatar.png' },
  { code: 'arabie_saoudite', flag: '/assets/flags/saudia.png' },
  { code: 'singapour', flag: '/assets/flags/singaoore.png' },
  { code: 'slovÃ©nie', flag: '/assets/flags/slovenia.png' },
  { code: 'afrique_du_sud', flag: '/assets/flags/southafrica.png' },
  { code: 'corÃ©e_du_sud', flag: '/assets/flags/southkorea.png' },
  { code: 'suÃ¨de', flag: '/assets/flags/swenden.png' },
  { code: 'tanzanie', flag: '/assets/flags/tanzania.png' },
  { code: 'thaÃ¯lande', flag: '/assets/flags/thailand.png' },
  { code: 'turquie', flag: '/assets/flags/turkey.png' },
  { code: 'vietnam', flag: '/assets/flags/vietnam.png' },
  { code: 'ouzbÃ©kistan', flag: '/assets/flags/uzepakistan.png' }
]

const getCountryInfo = (countryCode) => {
  if (!countryCode) return null
  return countries.find(country => country.code === countryCode.toLowerCase())
}

const editForm = ref({
  payment_status: '',
  processing_status: '',
  deposit_amount: null,
  discount: '',
  notes: '',
  service_id: null,
  selected_sub_services: [],
})

const statusEditing = ref(false)
const statusForm = ref({
  payment_status: '',
  processing_status: '',
  deposit_amount: null,
})
const statusSaving = ref(false)
const statusError = ref('')

// Bidirectional cancellation sync for status-only form
watch(() => statusForm.value.payment_status, (val) => {
  if (val === 'canceled') statusForm.value.processing_status = 'canceled'
})
watch(() => statusForm.value.processing_status, (val) => {
  if (val === 'canceled') statusForm.value.payment_status = 'canceled'
})

// Bidirectional cancellation sync
watch(() => editForm.value.payment_status, (val) => {
  if (val === 'canceled') editForm.value.processing_status = 'canceled'
})
watch(() => editForm.value.processing_status, (val) => {
  if (val === 'canceled') editForm.value.payment_status = 'canceled'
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
const orderSelectedSubServices = computed(() => {
  const raw = order.value.selected_sub_services || []
  // Normalize: support both [{name, price}] and [string] formats
  if (raw.length && typeof raw[0] === 'object') return raw
  // If stored as string names, resolve against service
  return getSelectedSubServices(order.value.service, raw)
})
const orderSubServicesTotal = computed(() => {
  let subTotal = 0
  for (const item of orderSelectedSubServices.value) {
    const qty = item.quantity || 1
    subTotal += (item.price || 0) * qty
  }
  return subTotal
})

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
  const mainMember = order.value.order_members?.find(m => m.is_main) || order.value.order_members?.[0]
  const quantities = {}
  if (order.value.selected_sub_services) {
    order.value.selected_sub_services.forEach(item => {
      if (typeof item === 'object' && item.name) {
        quantities[item.name] = item.quantity || 1
      } else if (typeof item === 'string') {
        quantities[item] = 1
      }
    })
  }

  editForm.value = {
    main_member_first_name: mainMember?.first_name || '',
    main_member_last_name: mainMember?.last_name || '',
    payment_status: order.value.payment_status || 'no_payment',
    processing_status: order.value.processing_status || 'pending',
    deposit_amount: order.value.deposit_amount || null,
    discount: order.value.discount ?? null,
    notes: order.value.notes || '',
    service_id: order.value.service_id || order.value.service?.id || null,
    selected_sub_services: (order.value.selected_sub_services || []).map(item => typeof item === 'string' ? item : (item?.name || '')).filter(Boolean),
    sub_service_quantities: quantities,
  }
  editError.value = ''
  editing.value = true
}

const cancelEdit = () => {
  editing.value = false
  editError.value = ''
}

const startStatusEdit = () => {
  statusForm.value = {
    payment_status: order.value.payment_status || 'no_payment',
    processing_status: order.value.processing_status || 'pending',
    deposit_amount: order.value.deposit_amount || null,
  }
  statusError.value = ''
  statusEditing.value = true
}

const cancelStatusEdit = () => {
  statusEditing.value = false
  statusError.value = ''
}

const saveStatusEdit = async () => {
  try {
    statusSaving.value = true
    statusError.value = ''
    const payload = {
      payment_status: statusForm.value.payment_status,
      processing_status: statusForm.value.processing_status,
    }
    if (statusForm.value.payment_status === 'deposit') {
      payload.deposit_amount = statusForm.value.deposit_amount
    }
    await ordersStore.updateOrder(order.value.id, payload)
    statusEditing.value = false
  } catch (err) {
    statusError.value = err?.response?.data?.message || t('clientDetail.saveFailed')
  } finally {
    statusSaving.value = false
  }
}

const saveEdit = async () => {
  try {
    saving.value = true
    editError.value = ''
    const payload = {
      ...editForm.value,
      selected_sub_services: editForm.value.selected_sub_services.map(name => ({
        name,
        quantity: editForm.value.sub_service_quantities[name] || 1
      }))
    }
    await ordersStore.updateOrder(order.value.id, payload)
    editing.value = false
  } catch (err) {
    editError.value = err?.response?.data?.message || t('clientDetail.saveFailed')
  } finally {
    saving.value = false
  }
}

const deleteOrder = async () => {
  if (!confirm(t('clientDetail.deleteConfirm'))) return
  try {
    await ordersStore.deleteOrder(order.value.id)
    router.push('/orders')
  } catch (err) {
    alert(t('clientDetail.deleteFailed'))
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
    alert(t('clientDetail.receiptFailed'))
  }
}

const formatCurrency = (amount) => {
  return Math.round(amount || 0) + ' DZD'
}

const formatDate = (dateStr) => {
  if (!dateStr) return ''
  const d = new Date(dateStr)
  const day = String(d.getDate()).padStart(2, '0')
  const month = String(d.getMonth() + 1).padStart(2, '0')
  const year = d.getFullYear()
  return `${day}.${month}.${year}`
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

const statusLabel = (status) => (status ? t(`status.${status}`) : '')

const getProcessingStatusClass = (status) => {
  const map = {
    pending: 'bg-blue-500/10 text-blue-400 border border-blue-500/20',
    completed: 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20',
  }
  return map[status] || map.pending
}

const processingStatusLabel = (status) => (status ? t(`status.processing_${status}`) : '')

const selectedEditService = computed(() =>
  servicesStore.services.find(service => service.id === editForm.value.service_id) || null
)

const editAvailableSubServices = computed(() => getSubServices(selectedEditService.value))

const editSelectedSubServices = computed(() =>
  getSelectedSubServices(selectedEditService.value, editForm.value.selected_sub_services)
)

const editSubServicesTotal = computed(() => sumSubServices(editSelectedSubServices.value))
const editMaxDiscount = computed(() => selectedEditService.value ? (selectedEditService.value.max_discount ?? 0) : 0)
const editDiscountAmount = computed(() => editForm.value.discount !== null && editForm.value.discount !== '' ? Math.min(Number(editForm.value.discount), editMaxDiscount.value) : 0)
const editTotalAmount = computed(() => {
  let subTotal = 0
  for (const option of editSelectedSubServices.value) {
    const qty = editForm.value.sub_service_quantities?.[option.name] || 1
    subTotal += (option.price || 0) * qty
  }
  return Math.max(0, subTotal - editDiscountAmount.value)
})

watch(() => editForm.value.service_id, () => {
  const availableNames = new Set(editAvailableSubServices.value.map(option => option.name))
  editForm.value.selected_sub_services = editForm.value.selected_sub_services.filter(name => availableNames.has(name))
})
</script>

<template>
  <MainLayout>
      <div v-if="loading" class="flex items-center justify-center h-64">
      <div class="text-gray-400">{{ t('clientDetail.loading') }}</div>
    </div>
    <div v-else class="space-y-6">
      <!-- Header -->
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
          <div class="flex flex-wrap items-center gap-2 md:gap-3">
            <button @click="$router.back()" class="text-sm text-gray-400 hover:text-[var(--color-text-primary)] transition-colors">&larr; <span class="hidden sm:inline">{{ t('clientDetail.back') }}</span></button>
            <h2 class="text-lg md:text-xl font-bold text-[var(--color-text-primary)]">{{ t('clientDetail.title', { id: order.id }) }}</h2>
            <span class="badge uppercase text-[10px]" :class="getStatusClass(order.payment_status)">
              {{ statusLabel(order.payment_status) }}
            </span>
            <span class="badge uppercase text-[10px]" :class="getProcessingStatusClass(order.processing_status)">
              {{ processingStatusLabel(order.processing_status) }}
            </span>
          </div>
          <p class="page-subtitle mt-1 lg:ml-8 text-[11px] md:text-xs">{{ t('clientDetail.createdBy', { name: order.agent?.name, date: formatDate(order.created_at) }) }}</p>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
          <!-- Lock status badge -->
          <div v-if="canAlwaysEdit" class="bg-green-500/10 text-green-400 px-3 py-1.5 rounded-lg text-xs border border-green-500/20 flex items-center gap-1.5 shrink-0">{{ t('clientDetail.alwaysEditable') }}
          </div>
          <template v-else>
            <div v-if="!isLocked" class="bg-green-500/10 text-green-400 px-3 py-1.5 rounded-lg text-xs border border-green-500/20 flex items-center gap-1.5 font-mono shrink-0"><span>{{ remainingTime }}</span>
            </div>
            <div v-else class="bg-red-500/10 text-red-400 px-3 py-1.5 rounded-lg text-xs border border-red-500/20 flex items-center gap-1.5 shrink-0">{{ t('clientDetail.locked') }}
            </div>
          </template>

          <!-- Action buttons -->
          <div class="flex items-center gap-2 w-full sm:w-auto">
            <button v-if="!isLocked && !editing && !statusEditing" @click="startEdit" class="btn-primary flex-1 sm:flex-none px-3 py-1.5 text-xs flex items-center justify-center gap-1.5">{{ t('common.edit') }}
            </button>
            <button v-if="isLocked && !statusEditing && !editing" @click="startStatusEdit" class="flex-1 sm:flex-none px-3 py-1.5 text-xs flex items-center justify-center gap-1.5 rounded-lg font-semibold bg-amber-500/10 text-amber-400 border border-amber-500/20 hover:bg-amber-500/20 transition-colors">{{ t('clientDetail.changeStatus') }}
            </button>
            <button v-if="auth.role === 'admin'" @click="deleteOrder" class="btn-danger flex-1 sm:flex-none px-3 py-1.5 text-xs flex items-center justify-center gap-1.5">{{ t('common.delete') }}
            </button>
            <button @click="downloadReceipt" class="btn-secondary flex-1 sm:flex-none px-3 py-1.5 text-xs flex items-center justify-center gap-2">{{ t('clientDetail.downloadPdf') }}</button>
          </div>
        </div>
      </div>

      <!-- Edit form (inline overlay) -->
      <div v-if="editing" class="card-base p-5 border-[var(--color-primary)]/30 space-y-4">
        <div class="flex items-center justify-between border-b border-[var(--color-border)] pb-3">
          <h3 class="text-sm font-bold text-[var(--color-primary)] uppercase tracking-wider">{{ t('clientDetail.editingOrder') }}</h3>
          <button @click="cancelEdit" class="text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)] text-sm">{{ t('common.cancel') }}</button>
        </div>
        <p v-if="editError" class="text-red-400 text-sm bg-red-400/10 border border-red-400/20 rounded px-3 py-2">{{ editError }}</p>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="md:col-span-2 grid grid-cols-2 gap-4 border-b border-[var(--color-border)] pb-4 mb-2">
            <div>
              <label class="form-label">{{ t('clientForm.firstName') }}</label>
              <input type="text" v-model="editForm.main_member_first_name" class="input-base" />
            </div>
            <div>
              <label class="form-label">{{ t('clientForm.lastName') }}</label>
              <input type="text" v-model="editForm.main_member_last_name" class="input-base" />
            </div>
          </div>
          <div>
            <label class="form-label">{{ t('common.service') }}</label>
            <select v-model="editForm.service_id" class="input-base">
              <option v-for="s in servicesStore.services" :key="s.id" :value="s.id">{{ s.name }} &mdash; {{ Math.round(s.price || 0) }} DZD</option>
            </select>
          </div>
          <div>
            <label class="form-label">{{ t('clientForm.paymentStatus') }}</label>
            <select v-model="editForm.payment_status" class="input-base">
              <option value="paid">{{ t('status.paid') }}</option>
              <option value="deposit">{{ t('status.deposit') }}</option>
              <option value="no_payment">{{ t('status.no_payment') }}</option>
              <option value="canceled">{{ t('status.canceled') }}</option>
            </select>
          </div>
          <div>
            <label class="form-label">{{ t('clientDetail.processingStatus') }}</label>
            <select v-model="editForm.processing_status" class="input-base">
              <option value="pending">{{ t('status.processing_pending') }}</option>
              <option value="completed">{{ t('status.processing_completed') }}</option>
              <option value="canceled">{{ t('status.canceled') }}</option>
            </select>
            <p v-if="editForm.processing_status === 'completed' && editForm.payment_status !== 'paid'" class="text-[11px] text-red-400 mt-1">{{ t('clientDetail.completeRequiresPaid') }}</p>
          </div>
          <div v-if="editForm.payment_status === 'deposit'">
            <label class="form-label">{{ t('clientDetail.depositAmount') }}</label>
            <input type="number" v-model="editForm.deposit_amount" class="input-base" min="0" />
          </div>
          <div v-if="editMaxDiscount > 0">
            <label class="form-label">{{ t('clientForm.discount') }}</label>
            <input type="number" v-model="editForm.discount" class="input-base" min="0" placeholder="" />
            <p class="text-[11px] text-[var(--color-text-secondary)] mt-1">{{ t('clientForm.discountHint', { max: editMaxDiscount }) }}</p>
            <p v-if="editForm.discount > editMaxDiscount" class="text-[11px] text-red-400 mt-1">{{ t('clientForm.discountExceedsMax') }}</p>
          </div>
          <div v-if="editAvailableSubServices.length" class="md:col-span-2">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 mb-3">
              <label class="form-label mb-0">{{ t('clientForm.optionalServices') }}</label>
              <span class="text-xs text-[var(--color-text-secondary)]">{{ t('clientForm.optionalServicesHint') }}</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
              <label
                v-for="option in editAvailableSubServices"
                :key="option.name"
                class="flex items-start gap-3 rounded-lg border p-3 cursor-pointer transition-colors"
                :class="editForm.selected_sub_services.includes(option.name) ? 'border-[var(--color-primary)] bg-[var(--color-primary)]/10 shadow-sm' : 'border-[var(--color-border)] bg-[var(--color-surface)] hover:border-[var(--color-primary)]/50 hover:bg-[var(--color-surface-2)]'"
              >
                <input
                  type="checkbox"
                  :value="option.name"
                  v-model="editForm.selected_sub_services"
                  class="mt-0.5 h-4 w-4 rounded border-gray-300 text-[var(--color-primary)] focus:ring-[var(--color-primary)]"
                />
                <div class="min-w-0 w-full flex flex-col">
                  <span class="block text-xs font-bold text-[var(--color-text-primary)] uppercase leading-tight">{{ option.name }}</span>
                  <span class="block text-xs text-[var(--color-primary)] font-semibold mt-1">{{ Math.round(option.price || 0) }} DZD</span>
                  
                  <div v-if="editForm.selected_sub_services.includes(option.name)" class="mt-2.5 flex items-center" @click.stop.prevent>
                    <div class="flex items-center rounded border border-[var(--color-border)] bg-black/10 overflow-hidden shrink-0">
                      <button type="button" @click.stop.prevent="editForm.sub_service_quantities[option.name] = Math.max(1, (editForm.sub_service_quantities[option.name] || 1) - 1)" class="w-7 h-7 flex items-center justify-center text-[var(--color-text-secondary)] hover:bg-white/10 hover:text-[var(--color-text-primary)] transition-colors text-sm font-bold border-r border-[var(--color-border)]">&minus;</button>
                      <span class="w-8 text-center text-xs font-bold text-[var(--color-text-primary)]">{{ editForm.sub_service_quantities[option.name] || 1 }}</span>
                      <button type="button" @click.stop.prevent="editForm.sub_service_quantities[option.name] = (editForm.sub_service_quantities[option.name] || 1) + 1" class="w-7 h-7 flex items-center justify-center text-[var(--color-text-secondary)] hover:bg-white/10 hover:text-[var(--color-text-primary)] transition-colors text-sm font-bold border-l border-[var(--color-border)]">&plus;</button>
                    </div>
                  </div>
                </div>
              </label>
            </div>
            <div class="mt-3 rounded-lg bg-[var(--color-surface)] border border-[var(--color-border)] px-3 py-2 text-xs text-[var(--color-text-secondary)] flex flex-wrap gap-x-4 gap-y-1">
              <span>{{ t('clientForm.subServicesTotal') }}: {{ formatCurrency(editSubServicesTotal) }}</span>
              <span v-if="editDiscountAmount" class="text-amber-400">{{ t('clientForm.discountLabel') }}: -{{ formatCurrency(editDiscountAmount) }}</span>
              <span class="font-bold text-[var(--color-text-primary)]">{{ t('clientForm.totalAmount') }}: {{ formatCurrency(editTotalAmount) }}</span>
            </div>
          </div>
          <div class="md:col-span-2">
            <label class="form-label">{{ t('common.notes') }}</label>
            <textarea v-model="editForm.notes" rows="2" class="input-base resize-none"></textarea>
          </div>
        </div>
        <div class="flex justify-end gap-3 pt-2">
          <button @click="cancelEdit" class="btn-secondary px-4 py-2 text-sm">{{ t('common.cancel') }}</button>
          <button @click="saveEdit" :disabled="saving" class="btn-primary px-6 py-2 text-sm">
            {{ saving ? `${t('common.loading')}` : t('common.saveChanges') }}
          </button>
        </div>
      </div>

      <!-- Status-only edit form (available even when locked) -->
      <div v-if="statusEditing" class="card-base p-5 border-amber-500/30 space-y-4">
        <div class="flex items-center justify-between border-b border-[var(--color-border)] pb-3">
          <h3 class="text-sm font-bold text-amber-400 uppercase tracking-wider">{{ t('clientDetail.changeStatus') }}</h3>
          <button @click="cancelStatusEdit" class="text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)] text-sm">{{ t('common.cancel') }}</button>
        </div>
        <p v-if="statusError" class="text-red-400 text-sm bg-red-400/10 border border-red-400/20 rounded px-3 py-2">{{ statusError }}</p>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div>
            <label class="form-label">{{ t('clientForm.paymentStatus') }}</label>
            <select v-model="statusForm.payment_status" class="input-base">
              <option value="paid">{{ t('status.paid') }}</option>
              <option value="deposit">{{ t('status.deposit') }}</option>
              <option value="no_payment">{{ t('status.no_payment') }}</option>
              <option value="canceled">{{ t('status.canceled') }}</option>
            </select>
          </div>
          <div>
            <label class="form-label">{{ t('clientDetail.processingStatus') }}</label>
            <select v-model="statusForm.processing_status" class="input-base">
              <option value="pending">{{ t('status.processing_pending') }}</option>
              <option value="completed">{{ t('status.processing_completed') }}</option>
              <option value="canceled">{{ t('status.canceled') }}</option>
            </select>
            <p v-if="statusForm.processing_status === 'completed' && statusForm.payment_status !== 'paid'" class="text-[11px] text-red-400 mt-1">{{ t('clientDetail.completeRequiresPaid') }}</p>
          </div>
          <div v-if="statusForm.payment_status === 'deposit'">
            <label class="form-label">{{ t('clientDetail.depositAmount') }}</label>
            <input type="number" v-model="statusForm.deposit_amount" class="input-base" min="0" />
          </div>
        </div>
        <div class="flex justify-end gap-3 pt-2">
          <button @click="cancelStatusEdit" class="btn-secondary px-4 py-2 text-sm">{{ t('common.cancel') }}</button>
          <button @click="saveStatusEdit" :disabled="statusSaving" class="px-6 py-2 text-sm rounded-lg font-semibold bg-amber-500 text-white hover:bg-amber-600 transition-colors disabled:opacity-50">
            {{ statusSaving ? `${t('common.loading')}` : t('common.saveChanges') }}
          </button>
        </div>
      </div>

      <!-- Content -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main details -->
        <div class="lg:col-span-2 space-y-6">
          <div class="card-base p-0 overflow-hidden">
            <div class="p-4 border-b border-[var(--color-border)] bg-white/[0.02]">
              <h3 class="text-sm font-bold text-[var(--color-text-primary)] uppercase tracking-wider">{{ t('clientDetail.applicants', { count: order.order_members?.length || 0 }) }}</h3>
            </div>
            <div class="p-6 space-y-4">
              <div v-for="(member, idx) in order.order_members" :key="idx" class="p-4 rounded-lg border border-[var(--color-border)] bg-white/[0.02] flex items-start gap-4">
                <div class="w-10 h-10 rounded-full bg-[var(--color-surface-2)] flex items-center justify-center text-[var(--color-primary)] font-bold text-lg shrink-0">
                  {{ member.first_name?.charAt(0) }}
                </div>
                <div class="flex-1">
                  <div class="flex justify-between">
                    <h4 class="text-[var(--color-text-primary)] font-extrabold uppercase text-[15px]">{{ member.first_name }} {{ member.last_name }}</h4>
                    <span v-if="member.is_main" class="text-[10px] uppercase tracking-wider bg-[var(--color-primary)]/10 text-[var(--color-primary)] px-2 py-0.5 rounded">{{ t('clientForm.mainApplicant') }}</span>
                  </div>
                  <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-2 text-xs md:text-sm text-[var(--color-text-secondary)]">
                    <div v-if="member.phone">{{ t('clientDetail.phone') }}: <span class="text-[var(--color-text-primary)]">{{ member.phone }}</span></div>
                    <div v-if="member.email">{{ t('clientDetail.email') }}: <span class="text-[var(--color-text-primary)]">{{ member.email }}</span></div>
                    <div v-if="member.passport_number">{{ t('clientDetail.passport') }}: <span class="text-[var(--color-text-primary)]">{{ member.passport_number }}</span></div>
                    <div v-if="member.passport_extraction_date">{{ t('clientDetail.extractionDate') }}: <span class="text-[var(--color-text-primary)]">{{ formatDate(member.passport_extraction_date) }}</span></div>
                    <div v-if="member.passport_expiry">{{ t('clientDetail.expiry') }}: <span class="text-[var(--color-text-primary)]">{{ formatDate(member.passport_expiry) }}</span></div>
                    <div v-if="member.passport_wilaya">{{ t('clientForm.placeOfExtraction') }}: <span class="text-[var(--color-text-primary)]">{{ member.passport_wilaya }}</span></div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Sidebar details -->
        <div class="space-y-6">
          <div class="card-base p-5">
            <h3 class="text-sm font-bold text-[var(--color-text-primary)] uppercase tracking-wider mb-4 border-b border-[var(--color-border)] pb-2">{{ t('clientDetail.serviceOverview') }}</h3>
            <div class="space-y-4">
              <div>
                <p class="text-xs text-[var(--color-text-secondary)] uppercase">{{ t('clientDetail.visaLine') }}</p>
                <p class="text-[var(--color-text-primary)] font-medium flex items-center mt-1">
                  <img 
                    v-if="order.service?.name && getCountryInfo(order.service.name)" 
                    :src="getCountryInfo(order.service.name).flag" 
                    :alt="t(`countries.${order.service.name.toLowerCase()}`)"
                    class="w-8 h-8 rounded-full object-cover border border-[var(--color-border)] mr-2"
                  />
                  <span v-else class="w-2 h-2 rounded-full bg-blue-500 mr-2 inline-block"></span>
                  <span v-if="order.service?.name">
                    {{ t(`countries.${order.service.name.toLowerCase()}`) || order.service.name }}
                  </span>
                  <span v-else>{{ t('common.unknown') }}</span>
                </p>
              </div>
              <div v-if="orderSelectedSubServices.length">
                <p class="text-xs text-[var(--color-text-secondary)] uppercase">{{ t('clientDetail.selectedSubServices') }}</p>
                <div class="mt-2 space-y-2">
                  <div
                    v-for="item in orderSelectedSubServices"
                    :key="item.name"
                    class="flex items-center justify-between gap-3 rounded-lg bg-[var(--color-surface)] border border-[var(--color-border)] px-3 py-2"
                  >
                    <span class="text-xs font-bold text-[var(--color-text-primary)] uppercase leading-tight">{{ item.name }}</span>
                    <span class="text-sm font-extrabold uppercase text-[var(--color-primary)] whitespace-nowrap">{{ formatCurrency(item.price) }} × {{ item.quantity || 1 }}</span>
                  </div>
                </div>
              </div>
              <div>
                <p class="text-xs text-[var(--color-text-secondary)] uppercase">{{ t('clientDetail.totalAmount') }}</p>
                <p class="text-2xl font-extrabold uppercase text-[var(--color-primary)] mt-1">{{ formatCurrency(order.total_amount) }}</p>
                <div class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-xs text-[var(--color-text-secondary)]">
                  <span class="font-extrabold uppercase text-[15px]">{{ t('clientForm.subServicesTotal') }}: {{ formatCurrency(orderSubServicesTotal) }}</span>
                  <span v-if="order.discount" class="text-amber-400 font-extrabold uppercase text-[15px]">{{ t('clientForm.discountLabel') }}: -{{ formatCurrency(order.discount) }}</span>
                </div>
              </div>
              <div v-if="order.payment_status === 'deposit' && order.deposit_amount">
                <p class="text-xs text-[var(--color-text-secondary)] uppercase">{{ t('clientDetail.depositPaid') }}</p>
                <p class="text-xl font-extrabold uppercase text-amber-400 mt-1">{{ formatCurrency(order.deposit_amount) }}</p>
              </div>
            </div>
          </div>

          <div class="card-base p-5">
            <h3 class="text-sm font-bold text-[var(--color-text-primary)] uppercase tracking-wider mb-4 border-b border-[var(--color-border)] pb-2">{{ t('clientDetail.internalNotes') }}</h3>
            <p class="text-sm text-[var(--color-text-secondary)] font-extrabold uppercase text-[15px]">{{ order.notes || t('clientDetail.noNotes') }}</p>
          </div>
        </div>
      </div>
    </div>
  </MainLayout>
</template>
