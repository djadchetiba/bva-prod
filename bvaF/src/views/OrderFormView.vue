<script setup>
import { useI18n } from '@/composables/useI18n'
import MainLayout from '@/components/layout/MainLayout.vue'
import { ref, onMounted, computed } from 'vue'
import { useServicesStore } from '@/stores/services'
import { useOrdersStore } from '@/stores/orders'
import { useRouter } from 'vue-router'

const servicesStore = useServicesStore()
const ordersStore = useOrdersStore()
const router = useRouter()
const { t } = useI18n()
const submitting = ref(false)
const errorMsg = ref('')

const form = ref({
  service_id: '',
  payment_status: 'no_payment',
  deposit_amount: null,
  notes: '',
  members: [
    { first_name: '', last_name: '', phone: '', passport_number: '', passport_expiry: '', passport_wilaya: '', is_main: true }
  ]
})

const recentOrders = ref([])

onMounted(async () => {
  await servicesStore.fetchServices()
  await ordersStore.fetchOrders()
  recentOrders.value = ordersStore.orders.slice(0, 5)
})

const addMember = () => {
  form.value.members.push({
    first_name: '', last_name: '', phone: '', passport_number: '', passport_expiry: '', passport_wilaya: '', is_main: false
  })
}

const removeMember = (index) => {
  form.value.members.splice(index, 1)
}

// Validate phone: exactly 10 digits
const isPhoneValid = (phone) => {
  if (!phone) return true // optional for non-main
  return /^\d{10}$/.test(phone)
}

// Validate passport: only digits, no limit
const isPassportValid = (passport) => {
  if (!passport) return true
  return /^\d+$/.test(passport)
}

const submitOrder = async () => {
  errorMsg.value = ''

  // Client-side validation
  for (const m of form.value.members) {
    if (m.is_main && m.phone && !isPhoneValid(m.phone)) {
      errorMsg.value = t('orderForm.phoneValidation')
      return
    }
    if (m.passport_number && !isPassportValid(m.passport_number)) {
      errorMsg.value = t('orderForm.passportValidation')
      return
    }
  }

  submitting.value = true
  try {
    const payload = {
      ...form.value,
      members: form.value.members.map(m => ({
        ...m,
        first_name: m.first_name || t('common.unknown'),
        last_name: m.last_name || '.',
        phone: m.phone ? String(m.phone) : null,
        passport_number: m.passport_number ? String(m.passport_number) : null,
        passport_expiry: m.passport_expiry ? m.passport_expiry : null,
      }))
    }
    const data = await ordersStore.createOrder(payload)
    router.push(`/orders/${data.id}`)
  } catch (err) {
    console.error('Failed to create order', err)
    const serverErrors = err.response?.data?.errors
    if (serverErrors) {
      errorMsg.value = Object.values(serverErrors).flat().join(' | ')
    } else {
      errorMsg.value = err.response?.data?.message || err.message || t('orderForm.createFailed')
    }
  } finally {
    submitting.value = false
  }
}

const selectedServicePrice = computed(() => {
  const s = servicesStore.services.find(x => x.id == form.value.service_id)
  return s ? Number(s.price) : 0
})
</script>

<template>
  <MainLayout>
    <div class="space-y-6">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="page-title">{{ t('orderForm.title') }}</h1>
          <p class="page-subtitle mt-1">{{ t('orderForm.subtitle') }}</p>
        </div>
      </div>

      <!-- Error Banner -->
      <div v-if="errorMsg" class="bg-red-500/10 border border-red-500/20 rounded-lg px-4 py-3 flex items-center gap-3">
        <span class="text-red-400 text-lg">⚠</span>
        <p class="text-sm text-red-400 font-medium">{{ errorMsg }}</p>
        <button @click="errorMsg = ''" class="ml-auto text-red-400 hover:text-red-300 text-sm">✕</button>
      </div>

      <form @submit.prevent="submitOrder" class="space-y-6">
        
        <!-- Members Section -->
        <div class="card-base space-y-6 relative overflow-hidden">
          <div class="absolute top-0 left-0 w-1 h-full bg-[var(--color-primary)]"></div>
          <div class="flex items-center justify-between">
            <h3 class="card-heading">{{ t('orderForm.applicants') }}</h3>
          </div>

          <div v-for="(member, index) in form.members" :key="index" class="p-5 rounded-lg border border-white/5 bg-white/[0.02] space-y-5 relative group">
            <div class="flex items-center justify-between mb-2">
              <span class="section-subheading" v-if="member.is_main">{{ t('orderForm.mainApplicant') }}</span>
              <span class="section-subheading text-gray-500" v-else>{{ t('orderForm.additionalMember', { index }) }}</span>
              
              <button v-if="!member.is_main" @click.prevent="removeMember(index)" class="text-xs text-red-400 hover:text-red-300 transition-colors bg-red-400/10 px-2 py-1 rounded md:opacity-0 md:group-hover:opacity-100">✕ {{ t('orderForm.remove') }}</button>
            </div>

            <!-- First Name & Last Name -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
              <div>
                <label class="form-label">{{ t('orderForm.firstName') }} <span class="required-asterisk">*</span></label>
                <input type="text" v-model="member.first_name" required class="input-base h-11" />
              </div>
              <div>
                <label class="form-label">{{ t('orderForm.lastName') }} <span class="required-asterisk">*</span></label>
                <input type="text" v-model="member.last_name" required class="input-base h-11" />
              </div>
            </div>

            <!-- Details grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
              <div v-if="member.is_main">
                <label class="form-label">{{ t('orderForm.phoneNumber') }} <span class="required-asterisk">*</span></label>
                <input 
                  type="tel" 
                  v-model="member.phone" 
                  required
                  pattern="\d{10}" 
                  maxlength="10" 
                  class="input-base h-11" 
                  @input="member.phone = member.phone.replace(/\D/g, '').slice(0, 10)"
                />
                <p v-if="member.phone && member.phone.length !== 10" class="text-[10px] text-amber-400 mt-1">{{ t('orderForm.mustBe10Digits') }}</p>
              </div>
              <div :class="{ 'sm:col-span-2 lg:col-span-1': !member.is_main }">
                <label class="form-label">{{ t('orderForm.passportNumber') }}</label>
                <input 
                  type="text" 
                  v-model="member.passport_number" 
                  class="input-base h-11" 
                  @input="member.passport_number = member.passport_number.replace(/\D/g, '')"
                />
              </div>
              <div>
                <label class="form-label">{{ t('orderForm.expiryDate') }}</label>
                <input type="date" v-model="member.passport_expiry" class="input-base h-11" />
              </div>
              <div>
                <label class="form-label">{{ t('orderForm.placeOfExtraction') }}</label>
                <input type="text" v-model="member.passport_wilaya" class="input-base h-11" />
              </div>
            </div>
          </div>

          <button @click.prevent="addMember" class="btn-add-member">+ {{ t('orderForm.addAnotherMember') }}</button>
        </div>

        <!-- Service & Payment Section -->
        <div class="card-base space-y-6">
          <h3 class="card-heading">{{ t('orderForm.serviceDetails') }}</h3>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <label class="form-label">{{ t('orderForm.visaLine') }} <span class="required-asterisk">*</span></label>
              <div class="relative">
                <select v-model="form.service_id" required class="input-base h-11 appearance-none cursor-pointer">
                  <option value="" disabled>{{ t('orderForm.selectService') }}</option>
                  <optgroup :label="t('common.favorites')">
                    <option v-for="s in servicesStore.services.filter(s => s.is_favorite)" :key="s.id" :value="s.id">{{ s.name }} - {{ s.price }} DZD</option>
                  </optgroup>
                  <optgroup :label="t('common.others')">
                    <option v-for="s in servicesStore.services.filter(s => !s.is_favorite)" :key="s.id" :value="s.id">{{ s.name }} - {{ s.price }} DZD</option>
                  </optgroup>
                </select>
              </div>
            </div>

            <div>
              <label class="form-label">{{ t('orderForm.paymentStatus') }} <span class="required-asterisk">*</span></label>
              <div class="relative">
                <select v-model="form.payment_status" class="input-base h-11 appearance-none cursor-pointer">
                  <option value="no_payment">{{ t('orderForm.pendingNoPayment') }}</option>
                  <option value="deposit">{{ t('orderForm.depositTaken') }}</option>
                  <option value="paid">{{ t('orderForm.fullyPaid') }}</option>
                </select>
              </div>
            </div>

            <div v-if="form.payment_status === 'deposit'" class="md:col-span-2">
              <label class="form-label">{{ t('orderForm.depositAmount') }} <span class="required-asterisk">*</span></label>
              <input type="number" v-model="form.deposit_amount" required min="0" class="input-base h-11" />
            </div>
          </div>

          <div>
            <label class="form-label">{{ t('orderForm.internalNotes') }}</label>
            <textarea v-model="form.notes" rows="3" class="input-base resize-none py-3"></textarea>
          </div>
          
          <div class="pt-4 border-t border-white/5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div v-if="form.service_id">
              <p class="text-[10px] uppercase tracking-wider text-[var(--color-text-secondary)] font-bold">{{ t('orderForm.totalAmount') }}</p>
              <p class="text-2xl font-bold text-[var(--color-text-primary)]">{{ selectedServicePrice * form.members.length }} <span class="text-sm font-bold text-[var(--color-primary)]">DZD</span></p>
            </div>
            <div v-else></div>
            
            <div class="flex gap-3 w-full sm:w-auto">
              <button type="button" @click="$router.push('/orders')" class="btn-secondary flex-1 sm:flex-none">{{ t('common.cancel') }}</button>
              <button type="submit" :disabled="submitting" class="btn-primary flex-1 sm:flex-none flex items-center justify-center gap-2 h-11">
                <span v-if="submitting">{{ t('orderForm.creating') }}</span>
                <span v-else>{{ t('orderForm.createOrder') }}</span>
              </button>
            </div>
          </div>
        </div>
      </form>
    </div>
  </MainLayout>
</template>
