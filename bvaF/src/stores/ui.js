import { defineStore } from 'pinia'

export const useUiStore = defineStore('ui', {
  state: () => ({
    sidebarOpen: true,
    darkMode: localStorage.getItem('bvab_theme') !== 'light',
    activeRoute: '/dashboard',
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
    }
  }
})
