import { defineStore } from 'pinia'

export const useUiStore = defineStore('ui', {
  state: () => ({
    sidebarOpen: false,
    darkMode: localStorage.getItem('bvab_theme') !== 'light',
    activeRoute: '/dashboard',
    language: localStorage.getItem('bvab_language') || 'en',
  }),
  actions: {
    toggleDarkMode() {
      this.darkMode = !this.darkMode
      localStorage.setItem('bvab_theme', this.darkMode ? 'dark' : 'light')
      if (this.darkMode) {
        document.documentElement.classList.remove('light-theme')
      } else {
        document.documentElement.classList.add('light-theme')
      }
    },
    initTheme() {
      if (!this.darkMode) {
        document.documentElement.classList.add('light-theme')
      } else {
        document.documentElement.classList.remove('light-theme')
      }
    },
    setLanguage(language) {
      this.language = language
      localStorage.setItem('bvab_language', language)
      document.documentElement.lang = language
    }
  }
})
