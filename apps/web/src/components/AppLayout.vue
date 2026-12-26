<template>
  <v-app class="app-shell">
    <header class="app-bar">
      <div class="app-bar-inner">
        <div>
          <p class="greeting">Halo, {{ firstName }}</p>
          <h1 class="screen-title cond">{{ title }}</h1>
        </div>
        <div class="app-bar-actions">
          <v-btn
            icon
            variant="text"
            :color="route.name === notifikasi ? 'primary' : 'muted'"
            :to="{ name: notifikasi }"
            :active="false"
            :aria-label="
              belumDibaca ? `Pemberitahuan, ${belumDibaca} belum dibaca` : 'Pemberitahuan'
            "
          >
            <v-badge
              :model-value="belumDibaca > 0"
              :content="belumDibaca"
              :max="9"
              color="primary"
              aria-hidden="true"
            >
              <v-icon size="24">mdi-bell-outline</v-icon>
            </v-badge>
          </v-btn>
          <v-btn
            icon="mdi-logout"
            variant="text"
            color="muted"
            aria-label="Keluar"
            @click="logout"
          />
        </div>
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
        :aria-current="route.name === tab.route ? 'page' : undefined"
      >
        <v-icon size="24" aria-hidden="true">{{ tab.icon }}</v-icon>
        <span>{{ tab.label }}</span>
      </router-link>
    </nav>
  </v-app>
</template>

<script setup lang="ts">
import { computed, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useToast } from 'vue-toastification'
import { useAuthStore } from '@/stores/auth'
import { auth as authApi } from '@/api'
import { useNotifikasi } from '@/composables/useNotifikasi'

export interface AppTab {
  route: string
  label: string
  icon: string
}

const props = defineProps<{
  tabs: AppTab[]
  roleLabel: string
  /** The route of the notices page */
  notifikasi: string
}>()

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const toast = useToast()

const firstName = computed(() => auth.user?.name?.split(' ')[0] ?? props.roleLabel)

const title = computed(
  () =>
    props.tabs.find((t) => t.route === route.name)?.label ?? route.meta.title ?? props.roleLabel,
)

// The notices page marks them read itself, so don't count while going there
const { belumDibaca, hitung } = useNotifikasi()
watch(
  () => route.name,
  (name) => name !== props.notifikasi && hitung(),
  { immediate: true },
)

async function logout() {
  try {
    await authApi.logout()
  } catch {
    // the token may already be gone
  }
  auth.logout()
  toast.success('Anda sudah keluar.', { timeout: 2000 })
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
  padding: 20px 12px 4px 16px;
}

.app-bar-actions {
  display: flex;
}

.greeting {
  font-size: 0.875rem;
  color: rgb(var(--v-theme-muted));
  margin: 0;
}

.screen-title {
  font-size: 2rem;
  font-weight: 800;
  line-height: 1.05;
  margin: 0;
}

.app-main {
  flex: 1;
  padding: 12px 16px calc(96px + env(safe-area-inset-bottom));
}

.app-nav {
  position: fixed;
  bottom: 0;
  left: 0;
  right: 0;
  z-index: 5;
  display: flex;
  justify-content: center;
  background: rgb(var(--v-theme-rail));
  border-top: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
  padding-bottom: env(safe-area-inset-bottom);
}

.nav-tab {
  flex: 1;
  max-width: 160px;
  min-height: 56px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 2px;
  padding: 8px 4px;
  font-size: 0.75rem;
  color: rgb(var(--v-theme-muted));
  text-decoration: none;
}

.nav-tab:hover {
  color: rgb(var(--v-theme-on-surface));
}

.nav-tab.active {
  color: rgb(var(--v-theme-primary));
  font-weight: 600;
}
</style>
