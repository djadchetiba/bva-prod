<script setup>
import MainLayout from '@/components/layout/MainLayout.vue'
import { ref, onMounted } from 'vue'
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
    { first_name: '', last_name: '', phone: '', passport_number: '', passport_expiry: '', passport_wilaya: '', is_main: true }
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
    first_name: '', last_name: '', phone: '', passport_number: '', passport_expiry: '', passport_wilaya: '', is_main: false
  })
}

const removeMember = (index) => {
  form.value.members.splice(index, 1)
}

const submitOrder = async () => {
  try {
    const data = await ordersStore.createOrder(form.value)
    router.push(`/orders/${data.id}`)
  } catch (err) {
    console.error('Failed to create order', err)
  }
}

const selectedServicePrice = ref(0)
const onServiceChange = () => {
  const s = servicesStore.services.find(x => x.id === form.value.service_id)
  selectedServicePrice.value = s ? s.price : 0
}
</script>

<template>
  <MainLayout>
    <div class="flex flex-col lg:flex-row gap-6">
      
      <!-- Left Panel: Order Form -->
      <div class="flex-1 space-y-6">
        <div class="flex items-center justify-between">
          <div>
            <h2 class="text-2xl font-bold text-white">New Order</h2>
            <p class="text-gray-400 text-sm mt-1">Create a new visa application file.</p>
          </div>
        </div>

        <form @submit.prevent="submitOrder" class="space-y-6">
          
          <!-- Members Section -->
          <div class="card-base space-y-6 relative overflow-hidden">
            <div class="absolute top-0 left-0 w-1 h-full bg-[var(--color-primary)]"></div>
            <div class="flex items-center justify-between">
              <h3 class="text-lg font-bold text-white flex items-center">
                <svg class="w-5 h-5 mr-2 text-[var(--color-primary)]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
                Applicants
              </h3>
            </div>

            <div v-for="(member, index) in form.members" :key="index" class="p-4 rounded-xl border border-white/5 bg-white/[0.02] space-y-4 relative group">
              <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-[var(--color-primary)]" v-if="member.is_main">Main Applicant</span>
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500" v-else>Additional Member #{{ index }}</span>
                
                <button v-if="!member.is_main" @click.prevent="removeMember(index)" class="text-gray-500 hover:text-red-400 transition-colors opacity-0 group-hover:opacity-100">
                  <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <label class="block text-xs text-gray-400 uppercase tracking-wider mb-1">First Name <span class="text-red-400">*</span></label>
                  <input type="text" v-model="member.first_name" required class="input-base" />
                </div>
                <div>
                  <label class="block text-xs text-gray-400 uppercase tracking-wider mb-1">Last Name <span class="text-red-400">*</span></label>
                  <input type="text" v-model="member.last_name" required class="input-base" />
                </div>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-3 gap-4" v-if="member.is_main || form.members.length === 1">
                <div>
                  <label class="block text-xs text-gray-400 uppercase tracking-wider mb-1">Phone</label>
                  <input type="tel" v-model="member.phone" class="input-base" />
                </div>
                <div>
                  <label class="block text-xs text-gray-400 uppercase tracking-wider mb-1">Passport No.</label>
                  <input type="text" v-model="member.passport_number" class="input-base" />
                </div>
                <div>
                  <label class="block text-xs text-gray-400 uppercase tracking-wider mb-1">Wilaya</label>
                  <input type="text" v-model="member.passport_wilaya" class="input-base" />
                </div>
              </div>
            </div>

            <button @click.prevent="addMember" class="flex items-center text-sm font-medium text-[var(--color-primary)] hover:text-teal-300 transition-colors bg-[var(--color-primary)]/10 px-4 py-2 rounded-lg">
              <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" /></svg>
              Add another member
            </button>
          </div>

          <!-- Service & Payment Section -->
          <div class="card-base space-y-6">
            <h3 class="text-lg font-bold text-white flex items-center">
              <svg class="w-5 h-5 mr-2 text-[var(--color-primary)]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
              Service details
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div>
                <label class="block text-xs text-gray-400 uppercase tracking-wider mb-1">Visa Line <span class="text-red-400">*</span></label>
                <div class="relative">
                  <select v-model="form.service_id" @change="onServiceChange" required class="input-base appearance-none cursor-pointer">
                    <option value="" disabled>Select a service...</option>
                    <optgroup label="Favorites">
                      <option v-for="s in servicesStore.services.filter(s => s.is_favorite)" :key="s.id" :value="s.id">{{ s.name }} - {{ s.price }} DZD</option>
                    </optgroup>
                    <optgroup label="Others">
                      <option v-for="s in servicesStore.services.filter(s => !s.is_favorite)" :key="s.id" :value="s.id">{{ s.name }} - {{ s.price }} DZD</option>
                    </optgroup>
                  </select>
                  <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                    <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                  </div>
                </div>
              </div>

              <div>
                <label class="block text-xs text-gray-400 uppercase tracking-wider mb-1">Payment Status <span class="text-red-400">*</span></label>
                <div class="relative">
                  <select v-model="form.payment_status" class="input-base appearance-none cursor-pointer">
                    <option value="no_payment">Pending (No payment)</option>
                    <option value="deposit">Deposit taken</option>
                    <option value="paid">Fully paid</option>
                  </select>
                  <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                    <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                  </div>
                </div>
              </div>

              <div v-if="form.payment_status === 'deposit'" class="md:col-span-2">
                <label class="block text-xs text-gray-400 uppercase tracking-wider mb-1">Deposit Amount (DZD) <span class="text-red-400">*</span></label>
                <input type="number" v-model="form.deposit_amount" required class="input-base" />
              </div>
            </div>

            <div>
              <label class="block text-xs text-gray-400 uppercase tracking-wider mb-1">Internal Notes</label>
              <textarea v-model="form.notes" rows="3" class="input-base resize-none" placeholder="Any specific requirements or notes for this application..."></textarea>
            </div>
            
            <div class="pt-4 border-t border-white/5 flex items-center justify-between">
              <div v-if="form.service_id">
                <p class="text-sm text-gray-400">Total Amount</p>
                <p class="text-2xl font-bold text-white">{{ (selectedServicePrice * form.members.length).toLocaleString() }} <span class="text-sm text-[var(--color-primary)]">DZD</span></p>
              </div>
              <div v-else></div>
              
              <div class="flex gap-3">
                <button type="button" @click="$router.push('/orders')" class="btn-secondary">Cancel</button>
                <button type="submit" class="btn-primary flex items-center">
                  <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                  Create Order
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
            <h3 class="text-sm font-bold text-white uppercase tracking-wider">Recent Creations</h3>
          </div>
          <div class="divide-y divide-white/5">
            <div v-for="order in recentOrders" :key="order.id" class="p-4 hover:bg-white/[0.02] transition-colors cursor-pointer" @click="$router.push(`/orders/${order.id}`)">
              <div class="flex justify-between items-start mb-1">
                <span class="text-xs font-semibold text-[var(--color-primary)]">{{ order.reference || order.id }}</span>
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
