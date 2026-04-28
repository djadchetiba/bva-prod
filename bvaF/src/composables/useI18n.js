import { computed } from 'vue'
import { useUiStore } from '@/stores/ui'
import { messages } from '@/i18n/messages'

const interpolate = (template, params = {}) =>
  String(template).replace(/\{(\w+)\}/g, (_, key) => params[key] ?? `{${key}}`)

export const useI18n = () => {
  const ui = useUiStore()

  const locale = computed(() => ui.language || 'en')
  const dict = computed(() => messages[locale.value] || messages.en)

  const t = (path, params = {}) => {
    const value = path.split('.').reduce((acc, key) => acc?.[key], dict.value)
    if (value == null) return path
    if (typeof value !== 'string') return value
    return interpolate(value, params)
  }

  return {
    locale,
    t,
  }
}
