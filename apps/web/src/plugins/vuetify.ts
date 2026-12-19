import { createVuetify, type ThemeDefinition } from 'vuetify'
import { icons } from './icons'

// One dark theme for the whole app: staff portal, member and instructor
// screens, and the guest schedule. Components take their colours from here,
// and CSS reads them as rgb(var(--v-theme-<name>)).
//
// The palette borrows from the gym floor: graphite iron for surfaces, chalk
// for text, and the colours of competition plates for meaning. Yellow is the
// one accent for actions; red, blue and green mark problems, information and
// success.
export const gymTheme: ThemeDefinition = {
  dark: true,
  colors: {
    background: '#15171a',
    surface: '#1e2125',
    'surface-bright': '#2a2e33',
    'surface-light': '#24282d',
    'surface-variant': '#2e3238',
    rail: '#1a1c20',
    'on-background': '#edebe6',
    'on-surface': '#edebe6',
    'on-surface-variant': '#edebe6',
    primary: '#f2c230',
    'primary-darken-1': '#d9a919',
    'primary-lighten-1': '#ffd95c',
    'on-primary': '#15171a',
    secondary: '#edebe6',
    'on-secondary': '#15171a',
    error: '#f0605d',
    'error-lighten-1': '#f58a87',
    success: '#4cc27a',
    'success-lighten-1': '#74d597',
    warning: '#f59e42',
    info: '#5b9bff',
    // Text greys, brightest first
    soft: '#c9cdd2',
    muted: '#a2a8af',
    subtle: '#8a9096',
    faint: '#5c6269',
  },
  variables: {
    'border-color': '#ffffff',
    'border-opacity': 0.08,
    'hover-opacity': 0.06,
    'focus-opacity': 0.12,
  },
}

const field = {
  variant: 'outlined',
  color: 'primary',
  bgColor: 'surface-light',
  density: 'comfortable',
} as const

// vite-plugin-vuetify imports only the components the templates use
export default createVuetify({
  icons,
  theme: { defaultTheme: 'gym', themes: { gym: gymTheme } },
  defaults: {
    VBtn: { rounded: 'lg' },
    VCard: { rounded: 'lg', flat: true },
    VTextField: field,
    VTextarea: field,
    VSelect: field,
    VAutocomplete: field,
    VProgressLinear: { color: 'primary' },
    VProgressCircular: { color: 'primary' },
    VDialog: { maxWidth: 440 },
  },
})
