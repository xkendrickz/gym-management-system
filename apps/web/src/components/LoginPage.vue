<template>
  <div class="login-wrapper">
    <main class="form-panel">
      <div class="form-inner">
        <div class="brand">
          <BrandMark :size="32" />
          <span class="brand-text cond">Gym Management</span>
        </div>

        <h1 class="login-title cond">Masuk</h1>
        <p class="login-subtitle">Untuk member, instruktur dan staf.</p>

        <v-alert
          v-if="loginError"
          type="error"
          variant="tonal"
          class="mb-5"
          density="compact"
          closable
          aria-live="polite"
          @click:close="loginError = ''"
        >
          {{ loginError }}
        </v-alert>

        <form @submit.prevent="login">
          <label class="field-label" for="login-username">Username</label>
          <v-text-field
            id="login-username"
            v-model="pegawai.username"
            name="username"
            placeholder="mis. budi…"
            :error-messages="validation.username?.[0]"
            autocomplete="username"
            autocapitalize="none"
            spellcheck="false"
          />

          <label class="field-label" for="login-password">Password</label>
          <v-text-field
            id="login-password"
            v-model="pegawai.password"
            name="password"
            :type="showPassword ? 'text' : 'password'"
            :error-messages="validation.password?.[0]"
            autocomplete="current-password"
          >
            <template #append-inner>
              <v-btn
                :icon="showPassword ? 'mdi-eye-off' : 'mdi-eye'"
                variant="text"
                size="small"
                color="muted"
                :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                @click="showPassword = !showPassword"
              />
            </template>
          </v-text-field>

          <v-btn
            type="submit"
            block
            size="large"
            :loading="loading"
            class="save-btn mt-1"
            height="52"
          >
            Masuk
          </v-btn>
        </form>

        <router-link :to="{ name: 'jadwal' }" class="guest-link">
          <v-icon size="18" aria-hidden="true">mdi-calendar-month</v-icon>
          Lihat jadwal kelas tanpa masuk
        </router-link>
      </div>
    </main>

    <!-- Today's classes, like the board by the gym door -->
    <aside class="board" aria-labelledby="board-title">
      <p class="board-day">{{ namaHari(today) }}</p>
      <h2 id="board-title" class="board-title cond">Kelas hari ini</h2>
      <ol v-if="todayClasses.length" class="board-list">
        <li v-for="(j, i) in todayClasses" :key="i" class="board-row">
          <span class="board-time cond num">{{ jam(j.jam) }}</span>
          <span class="board-class">
            <span class="board-name">{{ j.nama_kelas }}</span>
            <span class="board-meta">{{ j.nama_instruktur }}</span>
          </span>
        </li>
      </ol>
      <p v-else-if="!loadingJadwal" class="board-empty">Tidak ada kelas hari ini.</p>
    </aside>
  </div>
</template>

<script setup lang="ts">
import { computed, reactive, ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { ROLES, useAuthStore, type AuthUser, type Role } from '@/stores/auth'
import { auth as authApi, jadwalUmum } from '@/api'
import { apiError, statusOf } from '@/lib/apiError'
import type { JadwalPublik, LoginResult } from '@/api/types'
import { useToast } from 'vue-toastification'
import BrandMark from '@/components/BrandMark.vue'
import { useResource } from '@/composables/useResource'
import { jam } from '@/lib/format'
import { namaHari } from '@/lib/hari'

const router = useRouter()
const auth = useAuthStore()
const toast = useToast()

const pegawai = reactive({ username: '', password: '' })
const validation = ref<Record<string, string[]>>({})
const loginError = ref('')
const loading = ref(false)
const showPassword = ref(false)

const WEEK = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday']
const today = WEEK[new Date().getDay()] ?? 'monday'
const { data: jadwal, loading: loadingJadwal } = useResource<JadwalPublik[]>(
  () => jadwalUmum.publik(),
  [],
)
const todayClasses = computed(() =>
  jadwal.value.filter((j) => j.hari === today).sort((a, b) => a.jam.localeCompare(b.jam)),
)

onMounted(() => {
  document.title = 'Masuk · Gym Management System'
})

async function login() {
  loading.value = true
  loginError.value = ''
  validation.value = {}

  try {
    // One sign-in for every account (FR-AUT-01): the answer says which role
    const { token, role, user } = (await authApi.login(pegawai.username, pegawai.password)).data
    if (!isRole(role)) {
      loginError.value = 'Akun ini tidak punya akses.'
      return
    }
    auth.login(accountOf(user), token, role)
    toast.success(`Selamat datang, ${accountOf(user).name}.`, { timeout: 2000 })
    // Back from the dashboard leaves the app instead of returning here
    router.replace({ name: `${role}.beranda` })
  } catch (error) {
    const body = apiError(error)
    if (body?.errors) {
      validation.value = body.errors
    } else {
      loginError.value = loginFailure(statusOf(error), body?.message)
    }
  } finally {
    loading.value = false
  }
}

/** Why signing in failed: only a 401 means the username or password is wrong. */
function loginFailure(status: number | undefined, message?: string): string {
  if (status === 401) return 'Username atau password salah.'
  // Too many attempts: the API says how long to wait
  if (status === 429) return message ?? 'Terlalu banyak percobaan login. Coba lagi nanti.'
  if (status === undefined)
    return 'Server tidak bisa dihubungi. Periksa koneksi internet, lalu coba lagi.'
  return 'Server sedang bermasalah. Coba lagi beberapa saat lagi.'
}

function isRole(role: string | null): role is Role {
  return ROLES.includes(role as Role)
}

function accountOf(user: LoginResult['user']): AuthUser {
  if ('id_member' in user)
    return { id: user.id_member, name: user.nama_member, email: user.email ?? '' }
  if ('id_instruktur' in user)
    return { id: user.id_instruktur, name: user.nama_instruktur, email: '' }
  return { id: user.id_pegawai, name: user.nama_pegawai, email: '' }
}
</script>

<style scoped>
.login-wrapper {
  display: flex;
  min-height: 100vh;
  min-height: 100dvh;
  background: rgb(var(--v-theme-background));
}

.form-panel {
  width: 100%;
  max-width: 520px;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 2rem 1.5rem;
}

.form-inner {
  width: 100%;
  max-width: 380px;
}

.brand {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 3rem;
}

.brand-text {
  font-weight: 800;
  font-size: 1.625rem;
  line-height: 1;
}

.login-title {
  font-size: 3.5rem;
  font-weight: 800;
  line-height: 0.95;
  margin: 0 0 0.5rem;
}

.login-subtitle {
  font-size: 1rem;
  color: rgb(var(--v-theme-muted));
  margin: 0 0 2rem;
}

.guest-link {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  margin-top: 24px;
  min-height: 44px;
  color: rgb(var(--v-theme-soft));
  font-size: 0.9375rem;
  text-decoration: none;
}

.guest-link:hover {
  color: rgb(var(--v-theme-primary));
}

.board {
  flex: 1;
  display: none;
  flex-direction: column;
  justify-content: center;
  padding: 4rem clamp(3rem, 6vw, 6rem);
  background: rgb(var(--v-theme-rail));
  border-left: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
}

@media (min-width: 1024px) {
  .board {
    display: flex;
  }
}

.board-day {
  font-size: 1rem;
  color: rgb(var(--v-theme-primary));
  font-weight: 600;
  margin: 0;
}

.board-title {
  font-size: 4.5rem;
  font-weight: 800;
  line-height: 0.95;
  margin: 0.25rem 0 2.5rem;
}

.board-list {
  list-style: none;
  margin: 0;
  padding: 0;
  max-width: 640px;
}

.board-row {
  display: flex;
  align-items: baseline;
  gap: 2rem;
  padding: 1.25rem 0;
  border-top: 1px solid rgba(var(--v-border-color), 0.1);
}

.board-time {
  font-size: 3.5rem;
  font-weight: 700;
  line-height: 1;
  min-width: 5ch;
}

.board-class {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.board-name {
  font-size: 1.375rem;
  font-weight: 700;
}

.board-meta {
  color: rgb(var(--v-theme-muted));
}

.board-empty {
  font-size: 1.125rem;
  color: rgb(var(--v-theme-muted));
}
</style>
