<script setup>
import { computed, ref, onMounted, onUnmounted, nextTick, watch } from 'vue'
import { useI18n } from '@/composables/useI18n'

const props = defineProps({
  modelValue: {
    type: [String, Number],
    default: ''
  },
  required: {
    type: Boolean,
    default: false
  },
  disabled: {
    type: Boolean,
    default: false
  },
  placeholder: {
    type: String,
    default: ''
  },
  name: {
    type: String,
    default: ''
  },
  filterCountries: {
    type: Array,
    default: () => null
  }
})

const emit = defineEmits(['update:modelValue'])

const { t } = useI18n()

const isOpen = ref(false)
const dropdownRef = ref(null)
const searchQuery = ref('')
const searchInputRef = ref(null)

const allCountries = [
  { code: 'france', flag: '/assets/flags/france.png' },
  { code: 'italie', flag: '/assets/flags/italy.png' },
  { code: 'espagne', flag: '/assets/flags/spain.png' },
  { code: 'hollande', flag: '/assets/flags/holland.png' },
  { code: 'allemagne', flag: '/assets/flags/germany.png' },
  { code: 'belgique', flag: '/assets/flags/belgium.png' },
  { code: 'portugal', flag: '/assets/flags/portugal.png' },
  { code: 'malte', flag: '/assets/flags/malta.png' },
  { code: 'hongrie', flag: '/assets/flags/hangary.png' },
  { code: 'grèce', flag: '/assets/flags/greece.png' },
  { code: 'suisse', flag: '/assets/flags/swizeralnd.png' },
  { code: 'uk', flag: '/assets/flags/uk.png' },
  { code: 'canada', flag: '/assets/flags/canada.png' },
  { code: 'usa', flag: '/assets/flags/usa.png' },
  { code: 'china', flag: '/assets/flags/china.png' },
  { code: 'malaysia', flag: '/assets/flags/malaysia.png' },
  { code: 'autriche', flag: '/assets/flags/austria.png' },
  { code: 'azerbaïdjan', flag: '/assets/flags/azerbaijan.png' },
  { code: 'croatie', flag: '/assets/flags/croatia.png' },
  { code: 'tchéquie', flag: '/assets/flags/czech.png' },
  { code: 'danemark', flag: '/assets/flags/denmark.png' },
  { code: 'égypte', flag: '/assets/flags/egypt.png' },
  { code: 'finlande', flag: '/assets/flags/finland.png' },
  { code: 'inde', flag: '/assets/flags/india.png' },
  { code: 'indonésie', flag: '/assets/flags/indonesia.png' },
  { code: 'iran', flag: '/assets/flags/iran.png' },
  { code: 'japon', flag: '/assets/flags/japan.png' },
  { code: 'qatar', flag: '/assets/flags/qatar.png' },
  { code: 'arabie_saoudite', flag: '/assets/flags/saudia.png' },
  { code: 'singapour', flag: '/assets/flags/singaoore.png' },
  { code: 'slovénie', flag: '/assets/flags/slovenia.png' },
  { code: 'afrique_du_sud', flag: '/assets/flags/southafrica.png' },
  { code: 'corée_du_sud', flag: '/assets/flags/southkorea.png' },
  { code: 'suède', flag: '/assets/flags/swenden.png' },
  { code: 'tanzanie', flag: '/assets/flags/tanzania.png' },
  { code: 'thaïlande', flag: '/assets/flags/thailand.png' },
  { code: 'turquie', flag: '/assets/flags/turkey.png' },
  { code: 'vietnam', flag: '/assets/flags/vietnam.png' },
  { code: 'ouzbékistan', flag: '/assets/flags/uzepakistan.png' }
]

const countries = computed(() => {
  return props.filterCountries ? props.filterCountries : allCountries
})

const filteredCountries = computed(() => {
  if (!searchQuery.value) return countries.value
  const q = searchQuery.value.toLowerCase()
  return countries.value.filter(c => {
    const name = t(`countries.${c.code}`).toLowerCase()
    const code = c.code.toLowerCase()
    return name.includes(q) || code.includes(q)
  })
})

const selectedCountry = computed(() => {
  if (!props.modelValue) return null
  return countries.value.find(country => country.code === String(props.modelValue).toLowerCase())
})

const toggleDropdown = () => {
  if (!props.disabled) {
    isOpen.value = !isOpen.value
    if (isOpen.value) {
      searchQuery.value = ''
      nextTick(() => {
        searchInputRef.value?.focus()
      })
    }
  }
}

const selectCountry = (countryCode) => {
  emit('update:modelValue', countryCode)
  isOpen.value = false
  searchQuery.value = ''
}

const closeDropdown = (event) => {
  if (dropdownRef.value && !dropdownRef.value.contains(event.target)) {
    isOpen.value = false
    searchQuery.value = ''
  }
}

onMounted(() => {
  document.addEventListener('click', closeDropdown)
})

onUnmounted(() => {
  document.removeEventListener('click', closeDropdown)
})
</script>

<template>
  <div class="relative" ref="dropdownRef">
    <!-- Custom dropdown trigger -->
    <button
      type="button"
      @click="toggleDropdown"
      :disabled="disabled"
      :required="required"
      class="country-dropdown-trigger"
      :class="{ 'is-open': isOpen }"
    >
      <div class="flex items-center justify-between w-full">
        <div class="flex items-center gap-2">
          <img 
            v-if="selectedCountry" 
            :src="selectedCountry.flag" 
            :alt="t(`countries.${selectedCountry.code}`)"
            class="w-7 h-7 rounded-full object-cover border border-[var(--color-border)]"
          />
          <span v-if="selectedCountry" class="text-sm uppercase">
            {{ t(`countries.${selectedCountry.code}`) }}
          </span>
          <span v-else class="text-sm text-[var(--color-text-secondary)]">
            {{ placeholder || t('countryDropdown.selectCountry') }}
          </span>
        </div>
        <svg class="w-4 h-4 text-[var(--color-text-secondary)] transition-transform" :class="{ 'rotate-180': isOpen }" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
        </svg>
      </div>
    </button>

    <!-- Custom dropdown options -->
    <div v-if="isOpen" class="country-dropdown-options">
      <!-- Search input -->
      <div class="country-search-wrapper">
        <svg class="w-4 h-4 text-[var(--color-text-secondary)] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
        <input
          ref="searchInputRef"
          v-model="searchQuery"
          type="text"
          class="country-search-input"
          placeholder="Search..."
          @click.stop
        />
      </div>
      <div class="max-h-52 overflow-y-auto">
        <button
          v-for="country in filteredCountries"
          :key="country.code"
          type="button"
          @click="selectCountry(country.code)"
          class="country-option-item"
          :class="{ 'is-selected': modelValue === country.code }"
        >
          <div class="flex items-center gap-3">
            <img 
              :src="country.flag" 
              :alt="t(`countries.${country.code}`)"
              class="w-8 h-8 rounded-full object-cover border border-[var(--color-border)] flex-shrink-0"
            />
            <span class="text-sm uppercase">{{ t(`countries.${country.code}`) }}</span>
          </div>
        </button>
        <div v-if="filteredCountries.length === 0" class="px-4 py-3 text-sm text-[var(--color-text-secondary)] text-center">
          No results
        </div>
      </div>
    </div>

    <!-- Hidden input for form validation -->
    <input
      type="hidden"
      :value="modelValue"
      :required="required"
      :name="name"
    />
  </div>
</template>

<style scoped>
/* Dropdown trigger */
.country-dropdown-trigger {
  width: 100%;
  padding: 0.625rem 0.875rem;
  text-align: left;
  cursor: pointer;
  height: 2.75rem;
  font-size: 0.9375rem;
  background-color: var(--color-surface);
  border: 1px solid rgba(150, 150, 150, 0.2);
  border-radius: 8px;
  color: var(--color-text-primary);
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
  transition: all 0.2s ease;
}

.country-dropdown-trigger:hover {
  border-color: rgba(150, 150, 150, 0.4);
}

.country-dropdown-trigger:focus,
.country-dropdown-trigger.is-open {
  outline: none;
  border-color: var(--color-primary);
  box-shadow: 0 0 0 3px rgba(27, 58, 140, 0.15);
}

.country-dropdown-trigger:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.light-theme .country-dropdown-trigger {
  background-color: #ffffff;
  border-color: #e2e8f0;
  color: #0f172a;
}

.light-theme .country-dropdown-trigger:hover {
  border-color: #cbd5e1;
}

.light-theme .country-dropdown-trigger:focus,
.light-theme .country-dropdown-trigger.is-open {
  border-color: var(--color-brand-primary);
  box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.15);
}

/* Dropdown options container */
.country-dropdown-options {
  position: absolute;
  z-index: 50;
  width: 100%;
  margin-top: 0.25rem;
  background-color: var(--color-surface);
  border: 1px solid rgba(150, 150, 150, 0.2);
  border-radius: 8px;
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2), 0 4px 10px rgba(0, 0, 0, 0.1);
  max-height: 320px;
  overflow: hidden;
  animation: dropdownOpen 0.15s ease-out;
}

/* Search input inside dropdown */
.country-search-wrapper {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.5rem 0.75rem;
  border-bottom: 1px solid rgba(150, 150, 150, 0.2);
}

.country-search-input {
  flex: 1;
  background: transparent;
  border: none;
  outline: none;
  font-size: 0.8125rem;
  color: var(--color-text-primary);
  padding: 0.25rem 0;
}

.country-search-input::placeholder {
  color: var(--color-text-secondary);
  opacity: 0.7;
}

.light-theme .country-search-wrapper {
  border-bottom-color: #e2e8f0;
}

.light-theme .country-dropdown-options {
  background-color: #ffffff;
  border-color: #e2e8f0;
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.10), 0 1px 4px rgba(0, 0, 0, 0.06);
}

/* Individual option items */
.country-option-item {
  width: 100%;
  text-align: left;
  padding: 0.5rem 0.875rem;
  color: var(--color-text-primary);
  transition: background-color 0.15s ease;
  border-bottom: 1px solid transparent;
}

.country-option-item:hover {
  background-color: rgba(255, 255, 255, 0.05);
}

.country-option-item:last-child {
  border-bottom: none;
}

.country-option-item.is-selected {
  background-color: var(--color-primary);
  color: #0f1923;
}

.country-option-item.is-selected:hover {
  background-color: var(--color-primary);
  opacity: 0.85;
}

.light-theme .country-option-item:hover {
  background-color: #f1f5f9;
}

.light-theme .country-option-item.is-selected {
  background-color: var(--color-brand-primary);
  color: white;
}

.light-theme .country-option-item.is-selected:hover {
  background-color: var(--color-brand-primary-hover);
}

/* Animation for dropdown opening */
@keyframes dropdownOpen {
  from {
    opacity: 0;
    transform: translateY(-8px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}
</style>
