<script setup>
import { useI18n } from '@/composables/useI18n'
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const authStore = useAuthStore()
const { t } = useI18n()

const form = ref({
  email: '',
  password: '',
})

const error = ref('')
const loading = ref(false)
const showPassword = ref(false)

const handleLogin = async () => {
  error.value = ''
  loading.value = true
  try {
    await authStore.login(form.value)
    router.push('/dashboard')
  } catch (err) {
    error.value = err.response?.data?.message || t('login.failed')
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="min-h-screen bg-[var(--color-background)] flex flex-col justify-center py-12 sm:px-6 lg:px-8">
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
      <div class="flex justify-center mb-6">
        <img src="/logo.png" alt="BVA Logo" class="w-16 h-16 rounded-full object-cover shadow-lg" />
      </div>
      <h2 class="mt-2 text-center text-2xl font-bold text-[var(--color-text-primary)] tracking-tight">
        Bureau Visa Alger
      </h2>
      <p class="mt-1 text-center text-sm text-[var(--color-text-secondary)]">
        {{ t('login.subtitle') }}
      </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
      <div class="bg-[var(--color-surface)] py-8 px-6 shadow sm:rounded-lg border border-[var(--color-border)]">
        <form class="space-y-5" @submit.prevent="handleLogin">
          <div>
            <label for="email" class="form-label">{{ t('login.emailAddress') }}</label>
            <input 
              id="email" 
              name="email" 
              type="email" 
              autocomplete="email" 
              required 
              v-model="form.email"
              class="input-base"
            >
          </div>

          <div>
            <label for="password" class="form-label">{{ t('common.password') }}</label>
            <div class="relative">
              <input 
                id="password" 
                name="password" 
                :type="showPassword ? 'text' : 'password'" 
                autocomplete="current-password" 
                required 
                v-model="form.password"
                class="input-base pr-10"
              >
              <button type="button" @click="showPassword = !showPassword" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-200 transition-colors">
                <svg v-if="!showPassword" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                <svg v-else xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.878 9.878L3 3m6.878 6.878L21 21" /></svg>
              </button>
            </div>
          </div>

          <div v-if="error" class="text-red-400 text-sm bg-red-400/10 p-3 rounded border border-red-400/20">
            {{ error }}
          </div>

          <div>
            <button
              type="submit"
              :disabled="loading"
              class="btn-primary w-full py-2.5"
            >{{ loading ? t('login.signingIn') : t('login.signIn') }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
