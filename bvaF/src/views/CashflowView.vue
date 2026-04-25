<script setup>
import MainLayout from '@/components/layout/MainLayout.vue'
import { ref, onMounted } from 'vue'
import { useTransactionsStore } from '@/stores/transactions'

const transactionsStore = useTransactionsStore()

const transactionType = ref('cash_in')
const form = ref({
  amount: null,
  category: '',
  date: new Date().toISOString().split('T')[0],
  reference: `INV-2024-${Math.floor(Math.random() * 10000)}`,
  notes: ''
})

onMounted(() => {
  transactionsStore.fetchTransactions()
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
    form.value.reference = `INV-2024-${Math.floor(Math.random() * 10000)}`
  } catch (err) {
    console.error('Failed to create transaction', err)
  }
}

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('fr-DZ', { style: 'currency', currency: 'DZD' }).format(amount || 0)
}

const formatCategory = (cat) => {
  return cat ? cat.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase()) : 'Unknown'
}
</script>

<template>
  <MainLayout>
    <div class="space-y-6">
      <div>
        <h2 class="text-2xl font-bold text-white">Cash Flow</h2>
        <p class="text-gray-400 text-sm mt-1">Manage agency income and expenses.</p>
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
                <label class="block text-xs text-gray-400 uppercase tracking-wider mb-1">Amount (DZD) <span class="text-red-400">*</span></label>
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
                <label class="block text-xs text-gray-400 uppercase tracking-wider mb-1">Category <span class="text-red-400">*</span></label>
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
                  <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                    <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                  </div>
                </div>
              </div>

              <div class="grid grid-cols-2 gap-4">
                <div>
                  <label class="block text-xs text-gray-400 uppercase tracking-wider mb-1">Date</label>
                  <input type="date" v-model="form.date" class="input-base text-sm" />
                </div>
                <div>
                  <label class="block text-xs text-gray-400 uppercase tracking-wider mb-1">Reference</label>
                  <input type="text" v-model="form.reference" class="input-base text-sm text-gray-400" />
                </div>
              </div>

              <div>
                <label class="block text-xs text-gray-400 uppercase tracking-wider mb-1">Notes</label>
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
            <button class="text-sm text-[var(--color-primary)] font-medium">Download CSV</button>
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
                      <div class="w-8 h-8 rounded-full flex items-center justify-center mr-3 shrink-0" :class="t.type === 'cash_in' ? 'bg-green-500/10 text-green-400' : 'bg-red-500/10 text-red-400'">
                        <svg v-if="t.type === 'cash_in'" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 11l5-5m0 0l5 5m-5-5v12" /></svg>
                        <svg v-else class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 13l-5 5m0 0l-5-5m5 5V6" /></svg>
                      </div>
                      <div>
                        <p class="text-sm font-medium text-[var(--color-text-primary)]">{{ formatCategory(t.category) }}</p>
                        <p class="text-xs text-[var(--color-text-secondary)]">{{ t.reference }}</p>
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
