<script setup>
import MainLayout from '@/components/layout/MainLayout.vue'
import { ref, onMounted, computed } from 'vue'
import { useServicesStore } from '@/stores/services'
import { useOrdersStore } from '@/stores/orders'
import { useRouter } from 'vue-router'

const servicesStore = useServicesStore()
const ordersStore = useOrdersStore()
const router = useRouter()

const form = ref({
  service_id: '',
  payment_status: 'no_payment',
  deposit_amount: null,
  notes: '',
  members: [
    { full_name: '', phone: '', passport_number: '', passport_expiry: '', passport_wilaya: '', is_main: true }
  ]
})

const recentOrders = ref([])

onMounted(async () => {
  await servicesStore.fetchServices()
  // Just to populate recent orders, we can fetch orders
  await ordersStore.fetchOrders()
  recentOrders.value = ordersStore.orders.slice(0, 5)
})

const addMember = () => {
  form.value.members.push({
    full_name: '', phone: '', passport_number: '', passport_expiry: '', passport_wilaya: '', is_main: false
  })
}

const removeMember = (index) => {
  form.value.members.splice(index, 1)
}

const submitOrder = async () => {
  try {
    const payload = {
      ...form.value,
      members: form.value.members.map(m => {
        const parts = (m.full_name || '').trim().split(' ')
        const first = parts.shift() || ''
        const last = parts.length > 0 ? parts.join(' ') : '.'
        return {
          ...m,
          first_name: first || 'Unknown',
          last_name: last,
          phone: m.phone ? String(m.phone) : null,
          passport_number: m.passport_number ? String(m.passport_number) : null,
          passport_expiry: m.passport_expiry ? m.passport_expiry : null,
        }
      })
    }
    const data = await ordersStore.createOrder(payload)
    router.push(`/orders/${data.id}`)
  } catch (err) {
    console.error('Failed to create order', err)
  }
}

const selectedServicePrice = computed(() => {
  // Use loose equality in case form.service_id is a string from v-model but s.id is a number
  const s = servicesStore.services.find(x => x.id == form.value.service_id)
  return s ? Number(s.price) : 0
})
</script>

<template>
  <MainLayout>
    <div class="flex flex-col lg:flex-row gap-6">
      
      <!-- Left Panel: Order Form -->
      <div class="flex-1 space-y-6">
        <div class="flex items-center justify-between">
          <div>
            <h1 class="page-title">New Order</h1>
            <p class="page-subtitle mt-1">Create a new visa application order.</p>
          </div>
        </div>

        <form @submit.prevent="submitOrder" class="space-y-6">
          
          <!-- Members Section -->
          <div class="card-base space-y-6 relative overflow-hidden">
            <div class="absolute top-0 left-0 w-1 h-full bg-[var(--color-primary)]"></div>
            <div class="flex items-center justify-between">
              <h3 class="card-heading">Applicants
              </h3>
            </div>

            <div v-for="(member, index) in form.members" :key="index" class="p-4 rounded-lg border border-white/5 bg-white/[0.02] space-y-4 relative group">
              <div class="flex items-center justify-between mb-2">
                <span class="section-subheading" v-if="member.is_main">Main Applicant</span>
                <span class="section-subheading text-gray-500" v-else>Additional Member #{{ index }}</span>
                
                <button v-if="!member.is_main" @click.prevent="removeMember(index)" class="text-xs text-gray-500 hover:text-red-400 transition-colors opacity-0 group-hover:opacity-100">✕ Remove</button>
              </div>

              <div class="grid grid-cols-1 gap-5">
                <div>
                  <label class="form-label">Full Name <span class="required-asterisk">*</span></label>
                  <input type="text" v-model="member.full_name" required class="input-base h-11" />
                </div>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 mt-5">
                <div v-if="member.is_main">
                  <label class="form-label">Phone Number</label>
                  <input type="number" v-model="member.phone" class="input-base h-11" />
                </div>
                <div :class="{ 'lg:col-span-2': !member.is_main }">
                  <label class="form-label">Passport Number</label>
                  <input type="number" v-model="member.passport_number" class="input-base h-11" />
                </div>
                <div>
                  <label class="form-label">Expiry Date</label>
                  <input type="date" v-model="member.passport_expiry" class="input-base h-11" />
                </div>
                <div>
                  <label class="form-label">Place of Extraction</label>
                  <input type="text" v-model="member.passport_wilaya" class="input-base h-11" />
                </div>
              </div>
            </div>

            <button @click.prevent="addMember" class="btn-add-member">+ Add another member</button>
          </div>

          <!-- Service & Payment Section -->
          <div class="card-base space-y-6">
            <h3 class="card-heading">Service details
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div>
                <label class="form-label">Visa Line <span class="required-asterisk">*</span></label>
                <div class="relative">
                  <select v-model="form.service_id" required class="input-base h-11 appearance-none cursor-pointer">
                    <option value="" disabled>Select a service...</option>
                    <optgroup label="Favorites">
                      <option v-for="s in servicesStore.services.filter(s => s.is_favorite)" :key="s.id" :value="s.id">{{ s.name }} - {{ s.price }} DZD</option>
                    </optgroup>
                    <optgroup label="Others">
                      <option v-for="s in servicesStore.services.filter(s => !s.is_favorite)" :key="s.id" :value="s.id">{{ s.name }} - {{ s.price }} DZD</option>
                    </optgroup>
                  </select>
                  <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none"></div>
                </div>
              </div>

              <div>
                <label class="form-label">Payment Status <span class="required-asterisk">*</span></label>
                <div class="relative">
                  <select v-model="form.payment_status" class="input-base h-11 appearance-none cursor-pointer">
                    <option value="no_payment">Pending (No payment)</option>
                    <option value="deposit">Deposit taken</option>
                    <option value="paid">Fully paid</option>
                  </select>
                  <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none"></div>
                </div>
              </div>

              <div v-if="form.payment_status === 'deposit'" class="md:col-span-2">
                <label class="form-label">Deposit Amount (DZD) <span class="required-asterisk">*</span></label>
                <input type="number" v-model="form.deposit_amount" required class="input-base h-11" />
              </div>
            </div>

            <div>
              <label class="form-label">Internal Notes</label>
              <textarea v-model="form.notes" rows="3" class="input-base resize-none py-3"></textarea>
            </div>
            
            <div class="pt-4 border-t border-white/5 flex items-center justify-between">
              <div v-if="form.service_id">
                <p class="text-sm text-[var(--color-text-secondary)]">Total Amount</p>
                <p class="text-2xl font-bold text-[var(--color-text-primary)]">{{ selectedServicePrice * form.members.length }} <span class="text-sm font-bold text-[var(--color-primary)]">DZD</span></p>
              </div>
              <div v-else></div>
              
              <div class="flex gap-3">
                <button type="button" @click="$router.push('/orders')" class="btn-secondary">Cancel</button>
                <button type="submit" class="btn-primary flex items-center">Create Order
                </button>
              </div>
            </div>
          </div>
        </form>
      </div>

      <!-- Right Panel: Recent activity -->
      <div class="w-full lg:w-80 shrink-0 space-y-6 hidden lg:block">
        <div class="card-base p-0 overflow-hidden">
          <div class="p-4 border-b border-white/5 bg-white/[0.02]">
            <h3 class="text-sm font-bold text-[var(--color-text-primary)] uppercase tracking-wider">Recent Creations</h3>
          </div>
          <div class="divide-y divide-white/5">
            <div v-for="order in recentOrders" :key="order.id" class="p-4 hover:bg-white/[0.02] transition-colors cursor-pointer" @click="$router.push(`/orders/${order.id}`)">
              <div class="flex justify-between items-start mb-1">
                <span class="text-xs font-semibold text-[var(--color-primary)]">Order #{{ order.id }}</span>
                <span class="text-xs text-[var(--color-text-secondary)]">{{ new Date(order.created_at).toLocaleDateString() }}</span>
              </div>
              <p class="text-sm font-medium text-[var(--color-text-primary)]">
                {{ order.order_members?.[0]?.first_name }} {{ order.order_members?.[0]?.last_name }}
              </p>
              <p class="text-xs text-[var(--color-text-secondary)] mt-1 flex items-center">
                <div class="w-1.5 h-1.5 rounded-full bg-blue-500 mr-1.5"></div>
                {{ order.service?.name }}
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </MainLayout>
</template>
