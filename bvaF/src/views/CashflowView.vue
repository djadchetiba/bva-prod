<script setup>
import MainLayout from '@/components/layout/MainLayout.vue'
import { ref, onMounted, watch } from 'vue'
import { useTransactionsStore } from '@/stores/transactions'

const transactionsStore = useTransactionsStore()
const period = ref('all_time')

const transactionType = ref('cash_in')
const form = ref({
  amount: null,
  category: '',
  date: new Date().toISOString().split('T')[0],

  notes: ''
})

onMounted(() => {
  transactionsStore.fetchTransactions({ period: period.value })
})

watch(period, (newPeriod) => {
  transactionsStore.fetchTransactions({ period: newPeriod })
})

const submitTransaction = async () => {
  try {
    const payload = {
      ...form.value,
      type: transactionType.value
    }
    await transactionsStore.createTransaction(payload)
    // reset form
    form.value.amount = null
    form.value.notes = ''

  } catch (err) {
    console.error('Failed to create transaction', err)
  }
}

const formatCurrency = (amount) => {
  return Math.round(amount || 0) + ' DZD'
}

const formatCategory = (cat) => {
  return cat ? cat.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase()) : 'Unknown'
}

const handleConfirm = async (id) => {
  try {
    await transactionsStore.confirmTransaction(id)
  } catch (err) {
    console.error('Failed to confirm', err)
  }
}

const handleReject = async (id) => {
  if (!confirm('Reject this pending transaction?')) return
  try {
    await transactionsStore.rejectTransaction(id)
  } catch (err) {
    console.error('Failed to reject', err)
  }
}
</script>

<template>
  <MainLayout>
    <div class="space-y-6">
      <div>
        <h2 class="page-title">Cash Flow</h2>
        <p class="page-subtitle mt-1">Manage agency income and expenses.</p>
      </div>

      <!-- Record Transaction Panel - Full Width -->
      <div class="bg-[var(--color-surface)] border border-gray-200 dark:border-[#1e293b] rounded-lg shadow-sm overflow-hidden">
        <div class="p-5 border-b border-gray-100 dark:border-[#1e293b] bg-white/[0.02]">
          <h3 class="text-sm font-bold text-[var(--color-text-primary)] uppercase tracking-wider">Record Movement</h3>
        </div>
        <form @submit.prevent="submitTransaction" class="p-5 space-y-5">
          <!-- Type Toggle -->
          <div class="flex p-1 bg-white/5 rounded-lg w-full max-w-xs">
            <button 
              type="button"
              @click="transactionType = 'cash_in'"
              class="flex-1 py-2 text-sm font-medium rounded-md transition-all duration-200"
              :class="transactionType === 'cash_in' ? 'bg-green-500/20 text-green-400 shadow-sm border border-green-500/30' : 'text-gray-400 hover:text-white'"
            >
              Cash In
            </button>
            <button 
              type="button"
              @click="transactionType = 'cash_out'"
              class="flex-1 py-2 text-sm font-medium rounded-md transition-all duration-200"
              :class="transactionType === 'cash_out' ? 'bg-red-500/20 text-red-400 shadow-sm border border-red-500/30' : 'text-gray-400 hover:text-white'"
            >
              Cash Out
            </button>
          </div>

          <!-- Fields Row -->
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
              <label class="form-label">Amount (DZD) <span class="required-asterisk">*</span></label>
              <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                  <span :class="transactionType === 'cash_in' ? 'text-green-400' : 'text-red-400'" class="font-bold">
                    {{ transactionType === 'cash_in' ? '+' : '-' }}
                  </span>
                </div>
                <input type="number" v-model="form.amount" required class="input-base pl-8 h-10" :class="transactionType === 'cash_in' ? 'focus:border-green-500' : 'focus:border-red-500'" />
              </div>
            </div>

            <div>
              <label class="form-label">Category <span class="required-asterisk">*</span></label>
              <select v-model="form.category" required class="input-base h-10 appearance-none cursor-pointer">
                <option value="" disabled>Select category...</option>
                <template v-if="transactionType === 'cash_in'">
                  <option value="client_payment">Client Payment</option>
                  <option value="other">Other Income</option>
                </template>
                <template v-else>
                  <option value="supplier_payment">Supplier Payment</option>
                  <option value="expense">General Expense</option>
                  <option value="other">Other Expense</option>
                </template>
              </select>
            </div>

            <div>
              <label class="form-label">Date</label>
              <input type="date" v-model="form.date" class="input-base h-10 text-sm" />
            </div>

            <div>
              <label class="form-label">Notes</label>
              <input type="text" v-model="form.notes" class="input-base h-10 text-sm" />
            </div>
          </div>

          <button type="submit" class="py-2.5 px-8 rounded-lg font-semibold transition-colors text-sm" :class="transactionType === 'cash_in' ? 'bg-green-500 hover:bg-green-400 text-green-950' : 'bg-red-500 hover:bg-red-400 text-red-950'">
            Record Transaction
          </button>
        </form>
      </div>

      <!-- Transactions Log - Full Width -->
      <div class="bg-[var(--color-surface)] border border-gray-200 dark:border-[#1e293b] rounded-lg shadow-sm overflow-hidden">
        <div class="p-5 border-b border-gray-100 dark:border-[#1e293b] bg-white/[0.02] flex justify-between items-center">
          <h3 class="text-sm font-bold text-[var(--color-text-primary)] uppercase tracking-wider">Transactions Log</h3>
          <select v-model="period" class="input-base !w-40 ml-4 text-sm py-1.5 appearance-none cursor-pointer">
            <option value="all_time">All Time</option>
            <option value="daily">Today</option>
            <option value="weekly">This Week</option>
            <option value="monthly">This Month</option>
            <option value="yearly">This Year</option>
          </select>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left">
            <thead>
              <tr class="border-b border-gray-100 dark:border-[#1e293b]">
                <th class="text-[10px] uppercase tracking-wider text-gray-500 font-bold px-6 py-4">Category / Ref</th>
                <th class="text-[10px] uppercase tracking-wider text-gray-500 font-bold px-6 py-4">Recorded by</th>
                <th class="text-[10px] uppercase tracking-wider text-gray-500 font-bold px-6 py-4">Status</th>
                <th class="text-[10px] uppercase tracking-wider text-gray-500 font-bold px-6 py-4 text-right">Amount</th>
                <th class="text-[10px] uppercase tracking-wider text-gray-500 font-bold px-6 py-4 text-right">Date</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-[#1e293b]/50">
              <tr v-for="t in transactionsStore.transactions" :key="t.id" class="hover:bg-gray-50 dark:hover:bg-white/[0.02] transition-colors" :class="t.status === 'pending' ? 'bg-amber-500/5' : ''">
                <td class="px-6 py-4">
                  <div class="flex items-center">
                    <div class="w-8 h-8 rounded flex items-center justify-center mr-3 shrink-0 text-xs font-bold" :class="t.type === 'cash_in' ? 'bg-green-500/10 text-green-400' : 'bg-red-500/10 text-red-400'">{{ t.type === 'cash_in' ? '+' : '−' }}</div>
                    <div>
                      <p class="text-sm font-medium text-[var(--color-text-primary)]">{{ formatCategory(t.category) }}</p>
                      <p v-if="t.order_id" class="text-[10px] text-[var(--color-text-secondary)]">Order #{{ t.order_id }}</p>
                    </div>
                  </div>
                </td>
                <td class="px-6 py-4">
                  <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-full bg-[var(--color-primary)]/10 border border-[var(--color-primary)]/20 flex items-center justify-center text-[10px] font-bold text-[var(--color-primary)] shrink-0">{{ t.recorded_by?.name?.charAt(0) || 'A' }}</div>
                    <span class="text-sm text-[var(--color-text-secondary)]">{{ t.recorded_by?.name || 'Unknown' }}</span>
                  </div>
                </td>
                <td class="px-6 py-4">
                  <template v-if="t.status === 'pending'">
                    <div class="flex items-center gap-1.5">
                      <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-400">Pending</span>
                      <button @click="handleConfirm(t.id)" class="px-2 py-0.5 text-[10px] font-bold uppercase rounded bg-green-500/10 text-green-400 hover:bg-green-500/20 transition-colors">✓ Confirm</button>
                      <button @click="handleReject(t.id)" class="px-2 py-0.5 text-[10px] font-bold uppercase rounded bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors">✕</button>
                    </div>
                  </template>
                  <span v-else class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400">Confirmed</span>
                </td>
                <td class="px-6 py-4 text-right font-bold" :class="t.type === 'cash_in' ? 'text-green-400' : 'text-red-400'">
                  {{ t.type === 'cash_in' ? '+' : '-' }}{{ formatCurrency(t.amount) }}
                </td>
                <td class="px-6 py-4 text-right">
                  <span class="text-xs text-[var(--color-text-secondary)]">{{ new Date(t.created_at).toLocaleDateString() }}</span>
                </td>
              </tr>
              <tr v-if="transactionsStore.transactions.length === 0">
                <td colspan="5" class="px-6 py-12 text-center text-sm text-gray-400">No transactions found for this period.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </MainLayout>
</template>
