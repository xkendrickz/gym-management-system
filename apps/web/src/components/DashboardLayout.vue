<template>
  <v-app>
    <a class="skip-link" href="#konten">Lewati ke konten</a>

    <v-navigation-drawer
      v-model="drawer"
      :permanent="mdAndUp"
      :temporary="!mdAndUp"
      width="256"
      color="rail"
      class="side-nav"
    >
      <div class="brand">
        <BrandMark />
        <span class="brand-text cond">Gym Management</span>
      </div>

      <nav :aria-label="`Menu ${roleLabel}`">
        <v-list density="comfortable" nav class="nav-list">
          <v-list-item
            :to="{ name: homeRoute }"
            exact
            rounded="lg"
            class="nav-item"
            prepend-icon="mdi-home-outline"
            title="Beranda"
          />
        </v-list>

        <template v-for="(group, i) in navGroups" :key="i">
          <p v-if="group.label" class="nav-label">{{ group.label }}</p>
          <v-list density="comfortable" nav class="nav-list">
            <v-list-item
              v-for="item in group.items"
              :key="item.name"
              :to="{ name: item.route }"
              rounded="lg"
              class="nav-item"
              :prepend-icon="item.icon"
              :title="item.label"
              :active="isActive(item)"
            />
          </v-list>
        </template>
      </nav>

      <template #append>
        <div class="account">
          <div class="avatar" aria-hidden="true">{{ userInitials }}</div>
          <div class="account-info">
            <p class="account-name">{{ auth.user?.name ?? roleLabel }}</p>
            <p class="account-role">{{ roleLabel }}</p>
          </div>
          <v-btn
            icon="mdi-logout"
            variant="text"
            color="muted"
            size="small"
            aria-label="Keluar"
            @click="logout"
          />
        </div>
      </template>
    </v-navigation-drawer>

    <v-app-bar v-if="!mdAndUp" flat color="rail" class="top-bar" density="comfortable">
      <v-app-bar-nav-icon aria-label="Buka menu" @click="drawer = !drawer" />
      <div class="brand brand-compact">
        <BrandMark :size="24" />
        <span class="brand-text cond">Gym Management</span>
      </div>
    </v-app-bar>

    <v-main>
      <div id="konten" class="content-wrapper" tabindex="-1">
        <router-view />
      </div>
    </v-main>
  </v-app>
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useDisplay } from 'vuetify'
import { useAuthStore } from '@/stores/auth'
import { useToast } from 'vue-toastification'
import { auth as authApi } from '@/api'
import BrandMark from '@/components/BrandMark.vue'

interface NavItem {
  name: string
  label: string
  icon: string
  route: string
}

interface NavGroup {
  label?: string
  items: NavItem[]
}

defineProps<{
  navGroups: NavGroup[]
  roleLabel: string
}>()

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()
const toast = useToast()
const { mdAndUp } = useDisplay()

const drawer = ref(mdAndUp.value)
watch(mdAndUp, (wide) => (drawer.value = wide))
// On a phone the menu closes once a page is picked
watch(
  () => route.fullPath,
  () => {
    if (!mdAndUp.value) drawer.value = false
  },
)

const homeRoute = computed(() => `${auth.role}.beranda`)

// A section stays highlighted on its create and edit pages too
const isActive = (item: NavItem) => route.name?.toString().startsWith(item.name) ?? false

const userInitials = computed(() =>
  (auth.user?.name ?? 'U')
    .split(' ')
    .map((n: string) => n[0])
    .join('')
    .toUpperCase()
    .slice(0, 2),
)

async function logout() {
  try {
    await authApi.logout()
  } catch {
    // proceed even if token already invalid
  }
  auth.logout()
  toast.success('Anda sudah keluar.', { timeout: 2000 })
  router.push({ name: 'login' })
}
</script>

<style scoped>
.skip-link {
  position: absolute;
  left: 12px;
  top: -48px;
  z-index: 10;
  padding: 10px 14px;
  border-radius: 8px;
  background: rgb(var(--v-theme-primary));
  color: rgb(var(--v-theme-on-primary));
  font-weight: 700;
  text-decoration: none;
}

.skip-link:focus {
  top: 12px;
}

.side-nav {
  border-right: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
}

.brand {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 22px 20px 18px;
}

.brand-compact {
  padding: 0 4px;
}

.brand-text {
  font-weight: 800;
  font-size: 1.375rem;
  line-height: 1;
  white-space: nowrap;
  color: rgb(var(--v-theme-on-surface));
}

.nav-list {
  padding: 0 12px;
  --v-list-prepend-gap: 14px;
}

.nav-label {
  font-size: 0.8125rem;
  font-weight: 500;
  color: rgb(var(--v-theme-subtle));
  padding: 18px 24px 4px;
  margin: 0;
}

.nav-item {
  color: rgb(var(--v-theme-soft));
  min-height: 42px;
  margin-bottom: 2px;
}

.nav-item.v-list-item--active {
  color: rgb(var(--v-theme-primary));
  font-weight: 600;
}

.account {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 14px 12px 14px 20px;
  border-top: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
}

.avatar {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  background: rgb(var(--v-theme-surface-variant));
  display: grid;
  place-items: center;
  font-size: 0.75rem;
  font-weight: 700;
  flex-shrink: 0;
}

.account-info {
  flex: 1;
  min-width: 0;
}

.account-name {
  font-size: 0.875rem;
  font-weight: 600;
  margin: 0;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.account-role {
  font-size: 0.8125rem;
  color: rgb(var(--v-theme-muted));
  margin: 0;
}

.top-bar {
  border-bottom: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
}

.content-wrapper {
  padding: 36px 40px 56px;
  max-width: 1280px;
  outline: none;
}

@media (max-width: 600px) {
  .content-wrapper {
    padding: 24px 16px 40px;
  }
}
</style>
