import { createVuetify, type ThemeDefinition } from 'vuetify'
import { icons } from './icons'

// One dark theme for the whole app: staff portal, member and instructor
// screens, and the guest schedule. Components take their colours from here,
// and CSS reads them as rgb(var(--v-theme-<name>)).
export const gymTheme: ThemeDefinition = {
  dark: true,
  colors: {
    background: '#0a0a0a',
    surface: '#111111',
    'surface-light': '#1a1a1a',
    'surface-variant': '#1a1a1a',
    'on-background': '#f1f5f9',
    'on-surface': '#f1f5f9',
    'on-surface-variant': '#f1f5f9',
    primary: '#f97316',
    'primary-darken-1': '#ea580c',
    'primary-lighten-1': '#fb923c',
    'on-primary': '#ffffff',
    error: '#ef4444',
    'error-lighten-1': '#f87171',
    success: '#22c55e',
    'success-lighten-1': '#4ade80',
    warning: '#eab308',
    info: '#60a5fa',
    // Text greys, brightest first
    soft: '#d1d5db',
    muted: '#9ca3af',
    subtle: '#6b7280',
    faint: '#4b5563',
  },
  variables: {
    'border-color': '#ffffff',
    'border-opacity': 0.06,
  },
}

const field = { variant: 'outlined', color: 'primary', bgColor: 'surface-light' } as const

// vite-plugin-vuetify imports only the components the templates use
export default createVuetify({
  icons,
  theme: { defaultTheme: 'gym', themes: { gym: gymTheme } },
  defaults: {
    VTextField: field,
    VTextarea: field,
    VSelect: field,
    VAutocomplete: field,
    VProgressLinear: { color: 'primary' },
    VProgressCircular: { color: 'primary' },
  },
})
