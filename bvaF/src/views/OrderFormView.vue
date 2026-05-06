<script setup>
import { useI18n } from '@/composables/useI18n'
import MainLayout from '@/components/layout/MainLayout.vue'
import CountryDropdown from '@/components/CountryDropdown.vue'
import { ref, onMounted, computed, watch } from 'vue'
import { useServicesStore } from '@/stores/services'
import { useOrdersStore } from '@/stores/orders'
import { useRouter } from 'vue-router'
import { getSubServices, getSelectedSubServices, sumSubServices } from '@/constants/subServices'

const servicesStore = useServicesStore()
const ordersStore = useOrdersStore()
const router = useRouter()
const { t } = useI18n()
const submitting = ref(false)
const errorMsg = ref('')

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

const selectedCountry = ref('')

const form = ref({
  service_id: '',
  selected_sub_services: [],
  sub_service_quantities: {},
  payment_status: 'no_payment',
  deposit_amount: null,
  discount: null,
  notes: '',
  members: [
    { first_name: '', last_name: '', phone: '', email: '', passport_number: '', passport_extraction_date: '', passport_expiry: '', passport_wilaya: '', is_main: true }
  ]
})

const recentOrders = ref([])

onMounted(async () => {
  await servicesStore.fetchServices()
  await ordersStore.fetchOrders()
  recentOrders.value = ordersStore.orders.slice(0, 5)
})

watch(selectedCountry, (newCountry) => {
  if (newCountry) {
    const service = servicesStore.services.find(s => s.name?.toLowerCase() === newCountry.toLowerCase())
    if (service) {
      form.value.service_id = service.id
    } else {
      form.value.service_id = ''
    }
  } else {
    form.value.service_id = ''
  }
  form.value.selected_sub_services = []
  form.value.sub_service_quantities = {}
})

const availableCountries = computed(() => {
  const serviceNames = servicesStore.services.map(s => s.name?.toLowerCase())
  return countries.filter(c => serviceNames.includes(c.code.toLowerCase()))
})

const addMember = () => {
  form.value.members.push({
    first_name: '', last_name: '', phone: '', email: '', passport_number: '', passport_extraction_date: '', passport_expiry: '', passport_wilaya: '', is_main: false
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

  // Validate country selection
  if (!selectedCountry.value) {
    errorMsg.value = t('clientForm.selectCountryRequired')
    return
  }

  // Client-side validation
  for (const m of form.value.members) {
    if (m.is_main && m.phone && !isPhoneValid(m.phone)) {
      errorMsg.value = t('clientForm.phoneValidation')
      return
    }
    if (m.passport_number && !isPassportValid(m.passport_number)) {
      errorMsg.value = t('clientForm.passportValidation')
      return
    }
  }

  submitting.value = true
  try {
    const payload = {
      ...form.value,
      selected_sub_services: form.value.selected_sub_services.map(name => ({
        name,
        quantity: form.value.sub_service_quantities[name] || 1
      })),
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
      errorMsg.value = err.response?.data?.message || err.message || t('clientForm.createFailed')
    }
  } finally {
    submitting.value = false
  }
}

const selectedService = computed(() => {
  if (!selectedCountry.value) return null
  return servicesStore.services.find(x => x.name?.toLowerCase() === selectedCountry.value.toLowerCase()) || null
})

const availableSubServices = computed(() => getSubServices(selectedService.value))

const selectedSubServices = computed(() =>
  getSelectedSubServices(selectedService.value, form.value.selected_sub_services)
)

const maxDiscount = computed(() => selectedService.value ? (selectedService.value.max_discount ?? 0) : 0)
const discountAmount = computed(() => form.value.discount !== null && form.value.discount !== '' ? Math.min(Number(form.value.discount), maxDiscount.value) : 0)
const orderTotalAmount = computed(() => {
  let subTotal = 0
  if (selectedSubServices.value.length > 0) {
    for (const option of selectedSubServices.value) {
      const qty = form.value.sub_service_quantities?.[option.name] || 1
      subTotal += (option.price || 0) * qty
    }
  } else {
    subTotal = (selectedService.value?.price || 0) * form.value.members.length
  }
  return Math.max(0, subTotal - discountAmount.value)
})
</script>

<template>
  <MainLayout>
    <div class="space-y-6">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="page-title">{{ t('clientForm.title') }}</h1>
          <p class="page-subtitle mt-1">{{ t('clientForm.subtitle') }}</p>
        </div>
      </div>

      <!-- Error Banner -->
      <div v-if="errorMsg" class="bg-red-500/10 border border-red-500/20 rounded-lg px-4 py-3 flex items-center gap-3">
        <span class="text-red-400 text-lg">âš </span>
        <p class="text-sm text-red-400 font-medium">{{ errorMsg }}</p>
        <button @click="errorMsg = ''" class="ml-auto text-red-400 hover:text-red-300 text-sm">âœ•</button>
      </div>

      <form @submit.prevent="submitOrder" class="space-y-6">
        
        <!-- Members Section -->
        <div class="card-base p-5 space-y-6 relative overflow-hidden">
          <div class="absolute top-0 left-0 w-1 h-full bg-[var(--color-primary)]"></div>
          <div class="flex items-center justify-between">
            <h3 class="card-heading">{{ t('clientForm.applicants') }}</h3>
          </div>

          <div v-for="(member, index) in form.members" :key="index" class="p-5 rounded-lg border border-[var(--color-border)] bg-white/[0.02] space-y-5 relative group">
            <div class="flex items-center justify-between mb-2">
              <span class="section-subheading" v-if="member.is_main">{{ t('clientForm.mainApplicant') }}</span>
              <span class="section-subheading text-gray-500" v-else>{{ t('clientForm.additionalMember', { index }) }}</span>
              
              <button v-if="!member.is_main" @click.prevent="removeMember(index)" class="text-xs text-red-400 hover:text-red-300 transition-colors bg-red-400/10 px-2 py-1 rounded">&times; {{ t('clientForm.remove') }}</button>
            </div>

            <!-- Mandatory: Last Name, First Name; Phone (main only) -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
              <div>
                <label class="form-label">{{ t('clientForm.lastName') }} <span class="required-asterisk">*</span></label>
                <input type="text" v-model="member.last_name" required class="input-base h-11 uppercase" />
              </div>
              <div>
                <label class="form-label">{{ t('clientForm.firstName') }} <span class="required-asterisk">*</span></label>
                <input type="text" v-model="member.first_name" required class="input-base h-11 uppercase" />
              </div>
              <div>
                <label class="form-label">{{ t('clientForm.phoneNumber') }} <span v-if="member.is_main" class="required-asterisk">*</span></label>
                <input 
                  type="tel" 
                  v-model="member.phone" 
                  :required="member.is_main"
                  pattern="\d{10}" 
                  maxlength="10" 
                  class="input-base h-11" 
                  @input="member.phone = member.phone.replace(/\D/g, '').slice(0, 10)"
                />
                <p v-if="member.is_main && !member.phone" class="text-[10px] text-amber-400 mt-1">{{ t('clientForm.mustBe10Digits') }}</p>
                <p v-else-if="member.phone && member.phone.length !== 10" class="text-[10px] text-amber-400 mt-1">{{ t('clientForm.mustBe10Digits') }}</p>
              </div>
            </div>

            <!-- Optional fields -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
              <div>
                <label class="form-label">{{ t('clientForm.email') }}</label>
                <input type="email" v-model="member.email" class="input-base h-11" />
              </div>
              <div>
                <label class="form-label">{{ t('clientForm.passportNumber') }}</label>
                <input 
                  type="text" 
                  v-model="member.passport_number" 
                  class="input-base h-11" 
                  @input="member.passport_number = member.passport_number.replace(/\D/g, '')"
                />
              </div>
              <div>
                <label class="form-label">{{ t('clientForm.extractionDate') }}</label>
                <input type="date" v-model="member.passport_extraction_date" class="input-base h-11" />
              </div>
              <div>
                <label class="form-label">{{ t('clientForm.expiryDate') }}</label>
                <input type="date" v-model="member.passport_expiry" class="input-base h-11" />
              </div>
              <div>
                <label class="form-label">{{ t('clientForm.placeOfExtraction') }}</label>
                <input type="text" v-model="member.passport_wilaya" class="input-base h-11 uppercase" />
              </div>
            </div>
          </div>

          <button @click.prevent="addMember" class="btn-add-member">+ {{ t('clientForm.addAnotherMember') }}</button>
        </div>

        <!-- Service & Payment Section -->
        <div class="card-base p-5 space-y-6">
          <h3 class="card-heading">{{ t('clientForm.serviceDetails') }}</h3>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <label class="form-label">{{ t('clientForm.visaLine') }} <span class="required-asterisk">*</span></label>
              <CountryDropdown v-model="selectedCountry" required :placeholder="t('countryDropdown.selectCountry')" :filter-countries="availableCountries" />
            </div>

            <div>
              <label class="form-label">{{ t('clientForm.paymentStatus') }} <span class="required-asterisk">*</span></label>
              <div class="relative">
                <select v-model="form.payment_status" class="input-base h-11 appearance-none cursor-pointer">
                  <option value="no_payment">{{ t('clientForm.pendingNoPayment') }}</option>
                  <option value="deposit">{{ t('clientForm.depositTaken') }}</option>
                  <option value="paid">{{ t('clientForm.fullyPaid') }}</option>
                </select>
              </div>
            </div>

            <div v-if="form.payment_status === 'deposit'" class="md:col-span-2">
              <label class="form-label">{{ t('clientForm.depositAmount') }} <span class="required-asterisk">*</span></label>
              <input type="number" v-model="form.deposit_amount" required min="0" class="input-base h-11" />
            </div>

            <div v-if="selectedCountry && maxDiscount > 0" class="md:col-span-2">
              <label class="form-label">{{ t('clientForm.discount') }}</label>
              <input type="number" v-model="form.discount" min="0" class="input-base h-11" placeholder="" />
              <p class="text-[11px] text-[var(--color-text-secondary)] mt-1">{{ t('clientForm.discountHint', { max: maxDiscount }) }}</p>
              <p v-if="form.discount > maxDiscount" class="text-[11px] text-red-400 mt-1">{{ t('clientForm.discountExceedsMax') }}</p>
            </div>
          </div>

          <div v-if="selectedCountry && availableSubServices.length" class="pt-5 border-t border-[var(--color-border)]">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 mb-3">
              <h4 class="text-xs font-bold uppercase tracking-wider text-[var(--color-text-primary)]">{{ t('clientForm.optionalServices') }}</h4>
              <p class="text-xs text-[var(--color-text-secondary)]">{{ t('clientForm.optionalServicesHint') }}</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
              <label
                v-for="option in availableSubServices"
                :key="option.name"
                class="flex items-start gap-3 rounded-lg border p-3 cursor-pointer transition-colors"
                :class="form.selected_sub_services.includes(option.name) ? 'border-[var(--color-primary)] bg-[var(--color-primary)]/10 shadow-sm' : 'border-[var(--color-border)] bg-[var(--color-surface)] hover:border-[var(--color-primary)]/50 hover:bg-[var(--color-surface-2)]'"
              >
                <input
                  type="checkbox"
                  :value="option.name"
                  v-model="form.selected_sub_services"
                  class="mt-0.5 h-4 w-4 rounded border-gray-300 text-[var(--color-primary)] focus:ring-[var(--color-primary)]"
                />
                <div class="min-w-0 w-full flex flex-col">
                  <span class="block text-xs font-bold text-[var(--color-text-primary)] uppercase leading-tight">{{ option.name }}</span>
                  <span class="block text-xs text-[var(--color-primary)] font-semibold mt-1">{{ Math.round(option.price || 0) }} DZD</span>
                  
                  <div v-if="form.selected_sub_services.includes(option.name)" class="mt-2.5 flex items-center" @click.stop.prevent>
                    <div class="flex items-center rounded border border-[var(--color-border)] bg-black/10 overflow-hidden shrink-0">
                      <button type="button" @click.stop.prevent="form.sub_service_quantities[option.name] = Math.max(1, (form.sub_service_quantities[option.name] || 1) - 1)" class="w-7 h-7 flex items-center justify-center text-[var(--color-text-secondary)] hover:bg-white/10 hover:text-[var(--color-text-primary)] transition-colors text-sm font-bold border-r border-[var(--color-border)]">&minus;</button>
                      <span class="w-8 text-center text-xs font-bold text-[var(--color-text-primary)]">{{ form.sub_service_quantities[option.name] || 1 }}</span>
                      <button type="button" @click.stop.prevent="form.sub_service_quantities[option.name] = (form.sub_service_quantities[option.name] || 1) + 1" class="w-7 h-7 flex items-center justify-center text-[var(--color-text-secondary)] hover:bg-white/10 hover:text-[var(--color-text-primary)] transition-colors text-sm font-bold border-l border-[var(--color-border)]">&plus;</button>
                    </div>
                  </div>
                </div>
              </label>
            </div>
          </div>

          <div>
            <label class="form-label">{{ t('clientForm.internalNotes') }}</label>
            <textarea v-model="form.notes" rows="3" class="input-base resize-none py-3"></textarea>
          </div>
          
          <div class="pt-4 border-t border-[var(--color-border)] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div v-if="selectedCountry">
              <p class="text-[10px] uppercase tracking-wider text-[var(--color-text-secondary)] font-bold">{{ t('clientForm.totalAmount') }}</p>
              <p class="text-2xl font-extrabold uppercase text-[var(--color-text-primary)]">{{ orderTotalAmount }} <span class="text-sm font-bold text-[var(--color-primary)]">DZD</span></p>
              <div class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-xs text-[var(--color-text-secondary)]">
                <span>{{ t('clientForm.subServicesTotal') }}: {{ sumSubServices(selectedSubServices) * form.members.length }} DZD</span>
                <span v-if="discountAmount" class="text-amber-400 font-extrabold uppercase text-[15px]">{{ t('clientForm.discountLabel') }}: -{{ discountAmount }} DZD</span>
              </div>
            </div>
            <div v-else></div>
            
            <div class="flex gap-3 w-full sm:w-auto">
              <button type="button" @click="$router.push('/orders')" class="btn-secondary flex-1 sm:flex-none">{{ t('common.cancel') }}</button>
              <button type="submit" :disabled="submitting" class="btn-primary flex-1 sm:flex-none flex items-center justify-center gap-2 h-11">
                <span v-if="submitting">{{ t('clientForm.creating') }}</span>
                <span v-else>{{ t('clientForm.createOrder') }}</span>
              </button>
            </div>
          </div>
        </div>
      </form>
    </div>
  </MainLayout>
</template>
