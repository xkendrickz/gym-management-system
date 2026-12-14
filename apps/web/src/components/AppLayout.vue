<template>
  <v-app class="app-shell">
    <header class="app-bar">
      <div class="app-bar-inner">
        <div class="brand">
          <div class="brand-icon"><v-icon color="primary" size="20">mdi-dumbbell</v-icon></div>
          <div>
            <p class="brand-title">{{ title }}</p>
            <p class="brand-sub">{{ auth.user?.name }}</p>
          </div>
        </div>
        <v-btn icon variant="text" size="small" aria-label="Logout" @click="logout">
          <v-icon color="grey">mdi-logout</v-icon>
        </v-btn>
      </div>
    </header>

    <main class="app-main">
      <router-view />
    </main>

    <nav class="app-nav" aria-label="Menu">
      <router-link
        v-for="tab in tabs"
        :key="tab.route"
        :to="{ name: tab.route }"
        class="nav-tab"
        :class="{ active: route.name === tab.route }"
      >
        <v-icon size="22">{{ tab.icon }}</v-icon>
        <span>{{ tab.label }}</span>
      </router-link>
    </nav>
  </v-app>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useToast } from 'vue-toastification'
import { useAuthStore } from '@/stores/auth'
import { auth as authApi } from '@/api'

export interface AppTab {
  route: string
  label: string
  icon: string
}

const props = defineProps<{ tabs: AppTab[]; roleLabel: string }>()

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const toast = useToast()

const title = computed(
  () => props.tabs.find((t) => t.route === route.name)?.label ?? props.roleLabel,
)

async function logout() {
  try {
    await authApi.logout()
  } catch {
    // the token may already be gone
  }
  auth.logout()
  toast.success('Berhasil Logout!', { timeout: 2000 })
  router.push({ name: 'login' })
}
</script>

<style scoped>
.app-shell {
  min-height: 100vh;
  min-height: 100dvh;
  background: rgb(var(--v-theme-background));
  color: rgb(var(--v-theme-on-surface));
  display: flex;
  flex-direction: column;
}

.app-bar {
  position: sticky;
  top: 0;
  z-index: 5;
  background: rgba(10, 10, 10, 0.92);
  backdrop-filter: blur(8px);
  border-bottom: 1px solid rgba(var(--v-border-color), 0.06);
  padding-top: env(safe-area-inset-top);
}

.app-bar-inner,
.app-main {
  width: 100%;
  max-width: 640px;
  margin: 0 auto;
}

.app-bar-inner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 10px 16px;
}

.brand {
  display: flex;
  align-items: center;
  gap: 10px;
}

.brand-icon {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: rgba(var(--v-theme-primary-lighten-1), 0.15);
  border: 1px solid rgba(var(--v-theme-primary-lighten-1), 0.25);
  display: grid;
  place-items: center;
}

.brand-title {
  font-family: 'Montserrat', sans-serif;
  font-weight: 800;
  font-size: 1.05rem;
  margin: 0;
  line-height: 1.2;
}

.brand-sub {
  font-size: 0.75rem;
  color: rgb(var(--v-theme-muted));
  margin: 0;
}

.app-main {
  flex: 1;
  padding: 16px 16px calc(88px + env(safe-area-inset-bottom));
}

.app-nav {
  position: fixed;
  bottom: 0;
  left: 0;
  right: 0;
  z-index: 5;
  display: flex;
  justify-content: center;
  background: rgb(var(--v-theme-surface));
  border-top: 1px solid rgba(var(--v-border-color), 0.08);
  padding-bottom: env(safe-area-inset-bottom);
}

.nav-tab {
  flex: 1;
  max-width: 160px;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 2px;
  padding: 10px 4px;
  font-size: 0.7rem;
  color: rgb(var(--v-theme-subtle));
  text-decoration: none;
}

.nav-tab.active {
  color: rgb(var(--v-theme-primary));
}
</style>
