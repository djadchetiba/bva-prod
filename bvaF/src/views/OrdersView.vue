<script setup>
import MainLayout from '@/components/layout/MainLayout.vue'
import { ref, onMounted, computed, watch } from 'vue'
import { useOrdersStore } from '@/stores/orders'
import { useAuthStore } from '@/stores/auth'
import { useRoute } from 'vue-router'

const ordersStore = useOrdersStore()
const auth = useAuthStore()
const route = useRoute()

const filters = ref({
  payment_status: 'All',
  search: ''
})

const tabs = ['All', 'Paid', 'Deposit', 'Pending', 'Canceled']

const fetchOrders = async () => {
  const params = {}
  if (filters.value.payment_status !== 'All') {
    params.payment_status = filters.value.payment_status.toLowerCase()
    if (params.payment_status === 'pending') params.payment_status = 'no_payment'
  }
  await ordersStore.fetchOrders(params)
}

onMounted(() => {
  // Read search from URL query if navigated from topbar
  if (route.query.search) {
    filters.value.search = route.query.search
  }
  fetchOrders()
})

watch(() => filters.value.payment_status, () => {
  fetchOrders()
})

const filteredOrders = computed(() => {
  let list = ordersStore.orders || []
  if (filters.value.search) {
    const s = filters.value.search.toLowerCase()
    list = list.filter(o => 
      String(o.reference || o.id).toLowerCase().includes(s) || 
      (o.agent && o.agent.name && o.agent.name.toLowerCase().includes(s)) ||
      (o.service && o.service.name && o.service.name.toLowerCase().includes(s)) ||
      o.order_members?.some(m => `${m.first_name} ${m.last_name}`.toLowerCase().includes(s))
    )
  }
  return list
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('fr-DZ', { style: 'currency', currency: 'DZD' }).format(amount || 0)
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

const formatStatus = (status) => {
  if (status === 'no_payment') return 'PENDING'
  if (!status) return ''
  return status.toUpperCase()
}

const getMainClient = (order) => {
  if (!order.order_members || order.order_members.length === 0) return 'Unknown'
  const main = order.order_members.find(m => m.is_main) || order.order_members[0]
  return `${main.first_name} ${main.last_name}`
}
</script>

<template>
  <MainLayout>
    <div class="space-y-6">
      <!-- Header Area -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
          <h2 class="text-2xl font-bold text-white">Orders</h2>
          <p class="text-gray-400 text-sm mt-1">Manage and track all visa applications.</p>
        </div>
        <div class="flex items-center gap-3">
          <button class="btn-secondary flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
            Export
          </button>
          <router-link v-if="auth.role !== 'accountant'" to="/orders/new" class="btn-primary flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
            New Order
          </router-link>
        </div>
      </div>

      <!-- Filters & Tabs -->
      <div class="card-base p-0 flex flex-col sm:flex-row sm:items-center justify-between border-b-0 rounded-b-none">
        <div class="flex overflow-x-auto p-2">
          <button
            v-for="tab in tabs"
            :key="tab"
            @click="filters.payment_status = tab"
            class="px-4 py-2 rounded-lg text-sm font-medium transition-colors whitespace-nowrap"
            :class="filters.payment_status === tab ? 'bg-white/10 text-[var(--color-text-primary)]' : 'text-gray-400 hover:text-white hover:bg-white/5'"
          >
            {{ tab }}
          </button>
        </div>
        <div class="p-3 border-t border-white/5 sm:border-t-0 sm:border-l sm:w-72">
          <div class="relative">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
              <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
              </svg>
            </div>
            <input type="text" v-model="filters.search" class="input-base pl-9 h-9 text-sm" placeholder="Search reference or client..." />
          </div>
        </div>
      </div>

      <!-- Table -->
      <div class="card-base p-0 overflow-hidden rounded-t-none border-t-0">
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr>
                <th class="table-header">Reference</th>
                <th class="table-header">Client</th>
                <th class="table-header">Service</th>
                <th class="table-header">Agent</th>
                <th class="table-header">Status</th>
                <th class="table-header text-right">Amount</th>
                <th class="table-header text-right">Date</th>
                <th class="table-header text-center">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="order in filteredOrders" :key="order.id" class="table-row group">
                <td class="table-cell font-medium text-[var(--color-primary)]">
                  <router-link v-if="auth.role !== 'accountant'" :to="`/orders/${order.id}`" class="hover:underline">{{ order.reference || order.id }}</router-link>
                  <span v-else>{{ order.reference || order.id }}</span>
                </td>
                <td class="table-cell font-medium text-[var(--color-text-primary)]">{{ getMainClient(order) }}</td>
                <td class="table-cell">
                  <span class="flex items-center text-sm text-[var(--color-text-secondary)]">
                    <div class="w-1.5 h-1.5 rounded-full bg-blue-500 mr-2"></div>
                    {{ order.service ? order.service.name : 'Unknown' }}
                  </span>
                </td>
                <td class="table-cell text-sm text-[var(--color-text-secondary)]">{{ order.agent ? order.agent.name : '' }}</td>
                <td class="table-cell">
                  <span class="badge" :class="getStatusClass(order.payment_status)">
                    {{ formatStatus(order.payment_status) }}
                  </span>
                </td>
                <td class="table-cell text-right font-medium text-[var(--color-text-primary)]">{{ formatCurrency(order.total_amount) }}</td>
                <td class="table-cell text-right text-sm text-[var(--color-text-secondary)]">{{ new Date(order.created_at).toLocaleDateString() }}</td>
                <td class="table-cell text-center">
                  <div v-if="auth.role !== 'accountant'" class="flex justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                    <router-link :to="`/orders/${order.id}`" class="p-1 text-gray-400 hover:text-[var(--color-primary)] hover:bg-[var(--color-primary)]/10 rounded transition-colors mr-1">
                      <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                      </svg>
                    </router-link>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </MainLayout>
</template>
