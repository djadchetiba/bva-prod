<script setup>
import MainLayout from '@/components/layout/MainLayout.vue'
import { ref, onMounted, computed } from 'vue'
import api from '@/services/api'

const users = ref([])
const isModalOpen = ref(false)
const editingUser = ref(null)
const error = ref('')
const searchQuery = ref('')

const form = ref({ name: '', email: '', password: '', role: 'agent', status: 'active' })

const loadUsers = async () => {
  try {
    const { data } = await api.get('/users')
    users.value = data.data || data
  } catch (err) {
    console.error('Failed to load users', err)
  }
}

onMounted(loadUsers)

const filteredUsers = computed(() => {
  if (!searchQuery.value) return users.value
  const q = searchQuery.value.toLowerCase()
  return users.value.filter(u => 
    u.name.toLowerCase().includes(q) || 
    u.email.toLowerCase().includes(q) ||
    u.role.toLowerCase().includes(q)
  )
})

const openCreate = () => {
  editingUser.value = null
  form.value = { name: '', email: '', password: '', role: 'agent', status: 'active' }
  error.value = ''
  isModalOpen.value = true
}

const openEdit = (user) => {
  editingUser.value = user
  form.value = { name: user.name, email: user.email, password: '', role: user.role, status: user.status }
  error.value = ''
  isModalOpen.value = true
}

const submitUser = async () => {
  try {
    error.value = ''
    const payload = { ...form.value }
    if (!payload.password) delete payload.password
    if (editingUser.value) {
      await api.put(`/users/${editingUser.value.id}`, payload)
    } else {
      await api.post('/users', payload)
    }
    isModalOpen.value = false
    await loadUsers()
  } catch (err) {
    error.value = err?.response?.data?.message || 'Failed to save user.'
  }
}

const deleteUser = async (user) => {
  if (!confirm(`Delete ${user.name}?`)) return
  try {
    await api.delete(`/users/${user.id}`)
    await loadUsers()
  } catch (err) {
    alert('Failed to delete user.')
  }
}

const toggleStatus = async (user) => {
  const newStatus = user.status === 'active' ? 'inactive' : 'active'
  try {
    await api.put(`/users/${user.id}`, { status: newStatus })
    user.status = newStatus
  } catch (err) {
    alert('Failed to update status.')
  }
}
</script>

<template>
  <MainLayout>
    <div class="space-y-6">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
          <h2 class="page-title">Users</h2>
          <p class="page-subtitle mt-1">Manage system access and roles.</p>
        </div>
        <div class="flex items-center gap-3">
          <div class="relative w-full sm:w-64">
            <input type="text" v-model="searchQuery" placeholder="Search users..." class="input-base h-9 text-sm px-3" />
          </div>
          <button @click="openCreate" class="btn-primary flex items-center">Add User
          </button>
        </div>
      </div>

      <!-- Table -->
      <div class="card-base p-0 overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr>
                <th class="table-header">Name</th>
                <th class="table-header">Email</th>
                <th class="table-header">Role</th>
                <th class="table-header">Status</th>
                <th class="table-header text-right">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="user in filteredUsers" :key="user.id" class="table-row">
                <td class="table-cell font-medium text-[var(--color-text-primary)]">
                  <div class="flex items-center">
                    <div class="h-8 w-8 rounded-full bg-[var(--color-primary)]/20 text-[var(--color-primary)] flex items-center justify-center font-bold mr-3">
                      {{ user.name.charAt(0).toUpperCase() }}
                    </div>
                    {{ user.name }}
                  </div>
                </td>
                <td class="table-cell text-[var(--color-text-secondary)]">{{ user.email }}</td>
                <td class="table-cell">
                  <span class="badge uppercase tracking-wider text-[10px]" :class="{
                    'bg-purple-500/10 text-purple-400 border border-purple-500/20': user.role === 'admin',
                    'bg-blue-500/10 text-blue-400 border border-blue-500/20': user.role === 'accountant',
                    'bg-teal-500/10 text-teal-400 border border-teal-500/20': user.role === 'agent'
                  }">{{ user.role }}</span>
                </td>
                <td class="table-cell">
                  <button @click="toggleStatus(user)" class="badge cursor-pointer transition-colors" :class="user.status === 'active' ? 'bg-green-500/10 text-green-400 hover:bg-green-500/20' : 'bg-gray-500/10 text-gray-400 hover:bg-gray-500/20'">
                    {{ user.status }}
                  </button>
                </td>
                <td class="table-cell text-right">
                  <button @click="openEdit(user)" class="text-gray-400 hover:text-[var(--color-primary)] transition-colors mr-3" title="Edit"></button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Modal Form -->
    <div v-if="isModalOpen" class="fixed inset-0 bg-[#0f1923]/80 backdrop-blur-sm z-50 flex items-center justify-center p-4">
      <div class="bg-[var(--color-surface)] border border-[var(--color-border)] rounded-lg w-full max-w-md overflow-hidden shadow-2xl">
        <div class="p-6 border-b border-white/5 flex justify-between items-center bg-white/[0.02]">
          <h3 class="text-xl font-bold text-[var(--color-text-primary)]">{{ editingUser ? 'Edit User' : 'Add User' }}</h3>
          <button @click="isModalOpen = false" class="text-gray-400 hover:text-white transition-colors text-sm">✕</button>
        </div>
        <form @submit.prevent="submitUser" class="p-6 space-y-4">
          <p v-if="error" class="text-red-400 text-sm bg-red-400/10 border border-red-400/20 rounded px-3 py-2">{{ error }}</p>
          <div>
            <label class="form-label">Full Name</label>
            <input v-model="form.name" type="text" required class="input-base" />
          </div>
          <div>
            <label class="form-label">Email Address</label>
            <input v-model="form.email" type="email" required class="input-base" />
          </div>
          <div>
            <label class="form-label">Password <span v-if="editingUser" class="lowercase text-gray-500 font-normal">(leave blank to keep current)</span></label>
            <input v-model="form.password" type="password" :required="!editingUser" class="input-base" />
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="form-label">Role</label>
              <select v-model="form.role" class="input-base">
                <option value="agent">Agent</option>
                <option value="accountant">Accountant</option>
              </select>
            </div>
            <div>
              <label class="form-label">Status</label>
              <select v-model="form.status" class="input-base">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
              </select>
            </div>
          </div>
          <div class="flex gap-3 pt-2">
            <button type="button" @click="isModalOpen = false" class="btn-secondary flex-1">Cancel</button>
            <button type="submit" class="btn-primary flex-1">{{ editingUser ? 'Save Changes' : 'Create User' }}</button>
          </div>
        </form>
      </div>
    </div>
  </MainLayout>
</template>

