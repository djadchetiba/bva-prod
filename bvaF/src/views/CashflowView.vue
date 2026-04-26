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
</script>

<template>
  <MainLayout>
    <div class="space-y-6">
      <div>
        <h2 class="page-title">Cash Flow</h2>
        <p class="page-subtitle mt-1">Manage agency income and expenses.</p>
      </div>

      <div class="flex flex-col lg:flex-row gap-6">
        <!-- Left Panel: Form -->
        <div class="w-full lg:w-1/3 shrink-0">
          <div class="card-base">
            <h3 class="text-lg font-bold text-white mb-6">Record movement</h3>
            
            <div class="flex p-1 bg-white/5 rounded-lg mb-6">
              <button 
                @click="transactionType = 'cash_in'"
                class="flex-1 py-2 text-sm font-medium rounded-md transition-all duration-200"
                :class="transactionType === 'cash_in' ? 'bg-green-500/20 text-green-400 shadow-sm border border-green-500/30' : 'text-gray-400 hover:text-white'"
              >
                Cash In
              </button>
              <button 
                @click="transactionType = 'cash_out'"
                class="flex-1 py-2 text-sm font-medium rounded-md transition-all duration-200"
                :class="transactionType === 'cash_out' ? 'bg-red-500/20 text-red-400 shadow-sm border border-red-500/30' : 'text-gray-400 hover:text-white'"
              >
                Cash Out
              </button>
            </div>

            <form @submit.prevent="submitTransaction" class="space-y-4">
              <div>
                <label class="form-label">Amount (DZD) <span class="required-asterisk">*</span></label>
                <div class="relative">
                  <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <span :class="transactionType === 'cash_in' ? 'text-green-400' : 'text-red-400'" class="font-bold">
                      {{ transactionType === 'cash_in' ? '+' : '-' }}
                    </span>
                  </div>
                  <input type="number" v-model="form.amount" required class="input-base pl-8" :class="transactionType === 'cash_in' ? 'focus:border-green-500' : 'focus:border-red-500'" />
                </div>
              </div>

              <div>
                <label class="form-label">Category <span class="required-asterisk">*</span></label>
                <div class="relative">
                  <select v-model="form.category" required class="input-base appearance-none cursor-pointer">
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
              </div>

              <div class="grid grid-cols-2 gap-4">
                <div>
                  <label class="form-label">Date</label>
                  <input type="date" v-model="form.date" class="input-base text-sm" />
                </div>
                <div></div>
              </div>

              <div>
                <label class="form-label">Notes</label>
                <textarea v-model="form.notes" rows="2" class="input-base resize-none text-sm"></textarea>
              </div>

              <button type="submit" class="w-full flex justify-center py-2.5 px-4 rounded-lg font-semibold transition-colors mt-2" :class="transactionType === 'cash_in' ? 'bg-green-500 hover:bg-green-400 text-green-950' : 'bg-red-500 hover:bg-red-400 text-red-950'">
                Record Transaction
              </button>
            </form>
          </div>
        </div>

        <!-- Right Panel: Logs -->
        <div class="flex-1 card-base p-0 flex flex-col overflow-hidden">
          <div class="p-6 border-b border-white/5 flex justify-between items-center bg-white/[0.02]">
            <h3 class="text-lg font-bold text-white">Latest Transactions log</h3>
            <div class="flex items-center gap-3">
              <select v-model="period" class="input-base !w-32 ml-4 text-sm py-1.5 appearance-none cursor-pointer">
                <option value="all_time">All Time</option>
                <option value="daily">Today</option>
                <option value="weekly">This Week</option>
                <option value="monthly">This Month</option>
                <option value="yearly">This Year</option>
              </select>
            </div>
          </div>
          <div class="flex-1 overflow-y-auto">
            <table class="w-full text-left">
              <thead>
                <tr>
                  <th class="table-header">Category / Ref</th>
                  <th class="table-header">Recorded by</th>
                  <th class="table-header text-right">Amount</th>
                  <th class="table-header text-right">Time</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-white/5">
                <tr v-for="t in transactionsStore.transactions" :key="t.id" class="table-row group">
                  <td class="table-cell">
                    <div class="flex items-center">
                      <div class="w-8 h-8 rounded flex items-center justify-center mr-3 shrink-0 text-xs font-bold" :class="t.type === 'cash_in' ? 'bg-green-500/10 text-green-400' : 'bg-red-500/10 text-red-400'">{{ t.type === 'cash_in' ? '+' : '−' }}</div>
                      <div>
                        <p class="text-sm font-medium text-[var(--color-text-primary)]">{{ formatCategory(t.category) }}</p>

                      </div>
                    </div>
                  </td>
                  <td class="table-cell">
                    <div class="flex items-center">
                      <div class="w-6 h-6 rounded-full bg-[var(--color-surface-2)] text-[10px] font-bold text-[var(--color-text-primary)] flex items-center justify-center mr-2">{{ t.recorded_by?.name?.charAt(0) || 'A' }}</div>
                      <span class="text-sm text-[var(--color-text-secondary)]">{{ t.recorded_by?.name || 'Unknown' }}</span>
                    </div>
                  </td>
                  <td class="table-cell text-right font-bold" :class="t.type === 'cash_in' ? 'text-green-400' : 'text-red-400'">
                    {{ t.type === 'cash_in' ? '+' : '-' }}{{ formatCurrency(t.amount) }}
                  </td>
                  <td class="table-cell text-right text-sm text-[var(--color-text-secondary)]">{{ new Date(t.created_at).toLocaleDateString() }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </MainLayout>
</template>
