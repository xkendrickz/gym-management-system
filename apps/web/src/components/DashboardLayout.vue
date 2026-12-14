<template>
  <v-app>
    <v-navigation-drawer v-model="drawer" :rail="rail" permanent>
      <div class="logo-area" @click="rail = !rail">
        <div class="logo-icon">
          <v-icon color="primary" size="20">mdi-dumbbell</v-icon>
        </div>
        <span v-if="!rail" class="logo-text">Gym Management</span>
        <v-spacer v-if="!rail" />
        <v-icon v-if="!rail" size="18" color="grey">mdi-chevron-left</v-icon>
      </div>

      <v-divider />

      <div v-if="!rail" class="user-card">
        <div class="user-avatar">{{ userInitials }}</div>
        <div class="user-info">
          <p class="user-name">{{ auth.user?.name ?? 'User' }}</p>
          <p class="user-role">{{ roleLabel }}</p>
        </div>
      </div>
      <div v-if="!rail" style="padding: 0 12px 8px">
        <v-divider />
      </div>

      <div v-if="!rail && navGroups.length > 0">
        <template v-for="group in navGroups" :key="group.label">
          <div class="nav-label">{{ group.label }}</div>
          <v-list density="compact" nav style="padding: 0 8px">
            <v-list-item
              v-for="item in group.items"
              :key="item.name"
              :to="{ name: item.route }"
              :value="item.name"
              active-color="primary"
              rounded="lg"
              class="nav-item"
              style="margin-bottom: 2px"
            >
              <template v-slot:prepend>
                <v-icon :icon="item.icon" size="20" />
              </template>
              <v-list-item-title>{{ item.label }}</v-list-item-title>
            </v-list-item>
          </v-list>
        </template>
      </div>

      <!-- Rail mode (icon only) -->
      <div v-if="rail">
        <v-list density="compact" nav style="padding: 0 8px">
          <v-list-item
            v-for="item in allNavItems"
            :key="item.name"
            :to="{ name: item.route }"
            :value="item.name"
            active-color="primary"
            rounded="lg"
            class="nav-item"
            style="margin-bottom: 2px"
          >
            <template v-slot:prepend>
              <v-icon :icon="item.icon" size="20" />
            </template>
          </v-list-item>
        </v-list>
      </div>

      <template v-slot:append>
        <v-divider class="mb-2" />
        <div style="padding: 0 8px 12px">
          <v-list-item rounded="lg" class="logout-item" @click="logout">
            <template v-slot:prepend>
              <v-icon icon="mdi-logout" size="20" />
            </template>
            <v-list-item-title v-if="!rail">Log Out</v-list-item-title>
          </v-list-item>
        </div>
      </template>
    </v-navigation-drawer>

    <v-app-bar flat class="top-bar">
      <v-app-bar-nav-icon @click="drawer = !drawer" color="grey" class="d-flex d-md-none" />
      <v-app-bar-title>
        <span class="page-title">{{ currentPageTitle }}</span>
      </v-app-bar-title>
      <template v-slot:append>
        <div class="topbar-right">
          <v-btn icon variant="text" color="grey" size="small">
            <v-icon size="20">mdi-bell-outline</v-icon>
          </v-btn>
          <div class="topbar-avatar">
            <span>{{ userInitials }}</span>
          </div>
        </div>
      </template>
    </v-app-bar>

    <v-main>
      <div class="content-wrapper">
        <router-view />
      </div>
    </v-main>
  </v-app>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useToast } from 'vue-toastification'
import { auth as authApi } from '@/api'

interface NavItem {
  name: string
  label: string
  icon: string
  route: string
}

interface NavGroup {
  label: string
  items: NavItem[]
}

const props = defineProps<{
  navGroups: NavGroup[]
  roleLabel: string
}>()

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()
const toast = useToast()

const drawer = ref(true)
const rail = ref(false)

const allNavItems = computed(() => props.navGroups.flatMap((g) => g.items))

const userInitials = computed(() => {
  const name = auth.user?.name ?? 'U'
  return name
    .split(' ')
    .map((n: string) => n[0])
    .join('')
    .toUpperCase()
    .slice(0, 2)
})

const currentPageTitle = computed(() => {
  const matched = allNavItems.value.find((item) => route.name?.toString().startsWith(item.name))
  return matched?.label ?? 'Dashboard'
})

async function logout() {
  try {
    await authApi.logout()
  } catch {
    // proceed even if token already invalid
  }
  auth.logout()
  toast.error('Berhasil Logout!', { timeout: 2000 })
  router.push({ name: 'login' })
}
</script>

<style scoped>
.logo-area {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 16px 14px;
  cursor: pointer;
  user-select: none;
}

.logo-icon {
  width: 34px;
  height: 34px;
  border-radius: 8px;
  background: rgba(var(--v-theme-primary-lighten-1), 0.15);
  border: 1px solid rgba(var(--v-theme-primary-lighten-1), 0.25);
  display: grid;
  place-items: center;
  flex-shrink: 0;
}

.logo-text {
  font-family: 'Montserrat', sans-serif;
  font-weight: 800;
  font-size: 1.1rem;
  color: rgb(var(--v-theme-on-surface));
  letter-spacing: -0.3px;
}

.user-card {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 14px;
}

.user-avatar {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  background: rgba(var(--v-theme-primary), 0.2);
  border: 1px solid rgba(var(--v-theme-primary), 0.3);
  display: grid;
  place-items: center;
  font-size: 0.7rem;
  font-weight: 700;
  color: rgb(var(--v-theme-primary));
  flex-shrink: 0;
}

.user-info {
  flex: 1;
  min-width: 0;
}

.user-name {
  font-size: 0.85rem;
  font-weight: 600;
  color: rgb(var(--v-theme-on-surface));
  margin: 0;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.user-role {
  font-size: 0.7rem;
  color: rgb(var(--v-theme-primary));
  margin: 0;
  font-weight: 500;
}

.nav-label {
  font-size: 0.65rem;
  font-weight: 600;
  color: rgb(var(--v-theme-faint));
  text-transform: uppercase;
  letter-spacing: 0.08em;
  padding: 8px 20px 4px;
}

.nav-item {
  color: rgb(var(--v-theme-muted));
}

.logout-item {
  color: rgb(var(--v-theme-subtle));
}

.logout-item:hover {
  color: rgb(var(--v-theme-error));
  background: rgba(var(--v-theme-error), 0.08);
}

.page-title {
  font-family: 'Montserrat', sans-serif;
  font-weight: 700;
  font-size: 1rem;
  color: rgb(var(--v-theme-on-surface));
}

.topbar-right {
  display: flex;
  align-items: center;
  gap: 8px;
  padding-right: 12px;
}

.topbar-avatar {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  background: rgba(var(--v-theme-primary), 0.2);
  border: 1px solid rgba(var(--v-theme-primary), 0.3);
  display: grid;
  place-items: center;
  font-size: 0.65rem;
  font-weight: 700;
  color: rgb(var(--v-theme-primary));
  cursor: pointer;
}

.top-bar {
  background: rgba(var(--v-theme-background), 0.9);
  backdrop-filter: blur(12px);
  border-bottom: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
}

.content-wrapper {
  padding: 24px;
  max-width: 1400px;
}
</style>
