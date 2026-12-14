<template>
  <div class="login-wrapper">
    <!-- Left: Form Panel -->
    <div class="form-panel">
      <div class="form-inner">
        <!-- Logo -->
        <div class="logo-area">
          <div class="logo-icon">
            <v-icon color="primary" size="28">mdi-dumbbell</v-icon>
          </div>
          <span class="logo-text">Gym Management</span>
        </div>

        <!-- Heading -->
        <h1 class="login-title">Welcome back.</h1>
        <p class="login-subtitle">Sign in as a member, instructor or staff.</p>

        <!-- Error alert -->
        <v-alert
          v-if="loginError"
          type="error"
          variant="tonal"
          class="mb-4"
          density="compact"
          closable
          @click:close="loginError = ''"
        >
          {{ loginError }}
        </v-alert>

        <!-- Form -->
        <form @submit.prevent="login">
          <div class="field-group">
            <label class="field-label">Username</label>
            <v-text-field
              v-model="pegawai.username"
              placeholder="Enter your username"
              variant="outlined"
              density="comfortable"
              :error-messages="validation.username?.[0]"
              autocomplete="username"
            />
          </div>

          <div class="field-group">
            <label class="field-label">Password</label>
            <v-text-field
              v-model="pegawai.password"
              placeholder="Enter your password"
              :type="showPassword ? 'text' : 'password'"
              variant="outlined"
              density="comfortable"
              :append-inner-icon="showPassword ? 'mdi-eye-off' : 'mdi-eye'"
              @click:append-inner="showPassword = !showPassword"
              :error-messages="validation.password?.[0]"
              autocomplete="current-password"
            />
          </div>

          <v-btn
            type="submit"
            block
            size="large"
            :loading="loading"
            class="login-btn mt-2"
            rounded="lg"
            height="52"
          >
            <span v-if="!loading">Let's Go →</span>
          </v-btn>
        </form>

        <router-link :to="{ name: 'jadwal' }" class="guest-link">
          <v-icon size="18">mdi-calendar-month</v-icon>
          Lihat jadwal kelas tanpa login
        </router-link>
      </div>
    </div>

    <!-- Right: Image Panel -->
    <div class="image-panel">
      <div class="image-overlay" />
      <div class="image-content">
        <div class="quote-card">
          <v-icon color="primary" size="32" class="mb-3">mdi-format-quote-open</v-icon>
          <p class="quote-text">
            "The resistance that you fight physically in the gym and the resistance that you fight
            in life can only build a strong character."
          </p>
          <p class="quote-author">— Arnold Schwarzenegger</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { reactive, ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore, type AuthUser, type Role } from '@/stores/auth'
import axios from 'axios'
import api from '@/lib/axios'
import { apiError } from '@/lib/apiError'
import type { LoginResult } from '@/api/types'
import { useToast } from 'vue-toastification'

const router = useRouter()
const auth = useAuthStore()
const toast = useToast()

const pegawai = reactive({ username: '', password: '' })
const validation = ref<Record<string, string[]>>({})
const loginError = ref('')
const loading = ref(false)
const showPassword = ref(false)

onMounted(() => {
  document.title = 'Login — Gym Management System'
  window.history.pushState(null, '', window.location.href)
  window.onpopstate = () => window.history.pushState(null, '', window.location.href)
})

async function login() {
  loading.value = true
  loginError.value = ''
  validation.value = {}

  try {
    // One sign-in for every account (FR-AUT-01): the answer says which role
    const response = await api.post<{ data: LoginResult }>('/login', {
      username: pegawai.username,
      password: pegawai.password,
    })
    const { token, role, user } = response.data.data
    if (!isRole(role)) {
      loginError.value = 'Akun ini tidak punya akses.'
      return
    }
    auth.login(accountOf(user), token, role)
    toast.success('Berhasil Login!', { timeout: 2000 })
    router.push({ name: `${role}.beranda` })
  } catch (error) {
    const body = apiError(error)
    if (body?.errors) {
      validation.value = body.errors
    } else {
      // e.g. 429 after too many attempts says how long to wait
      loginError.value =
        axios.isAxiosError(error) && error.response?.status === 429
          ? (body?.message ?? 'Terlalu banyak percobaan login. Coba lagi nanti.')
          : 'Username atau password salah.'
    }
  } finally {
    loading.value = false
  }
}

const ROLES: Role[] = ['admin', 'mo', 'kasir', 'member', 'instruktur']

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
.guest-link {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  margin-top: 20px;
  color: rgb(var(--v-theme-muted));
  font-size: 0.875rem;
  text-decoration: none;
}

.guest-link:hover {
  color: rgb(var(--v-theme-primary));
}

@import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800&family=Inter:wght@400;500&display=swap');

.login-wrapper {
  display: flex;
  height: 100vh;
  background-color: rgb(var(--v-theme-background));
  font-family: 'Inter', sans-serif;
}

/* ── Form Panel ── */
.form-panel {
  width: 100%;
  max-width: 480px;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 2rem;
  background-color: rgb(var(--v-theme-background));
  z-index: 1;
}

.form-inner {
  width: 100%;
  max-width: 380px;
}

.logo-area {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 2.5rem;
}

.logo-icon {
  width: 44px;
  height: 44px;
  border-radius: 10px;
  background: rgba(var(--v-theme-primary-lighten-1), 0.15);
  border: 1px solid rgba(var(--v-theme-primary-lighten-1), 0.3);
  display: grid;
  place-items: center;
}

.logo-text {
  font-family: 'Montserrat', sans-serif;
  font-weight: 800;
  font-size: 1.4rem;
  color: rgb(var(--v-theme-on-surface));
  letter-spacing: -0.3px;
}

.login-title {
  font-family: 'Montserrat', sans-serif;
  font-size: 2rem;
  font-weight: 800;
  color: rgb(var(--v-theme-on-surface));
  line-height: 1.2;
  margin-bottom: 0.5rem;
}

.login-subtitle {
  font-size: 0.95rem;
  color: rgb(var(--v-theme-subtle));
  margin-bottom: 2rem;
}

.field-group {
  margin-bottom: 0.25rem;
}

.field-label {
  display: block;
  font-size: 0.8rem;
  font-weight: 600;
  color: rgb(var(--v-theme-muted));
  text-transform: uppercase;
  letter-spacing: 0.05em;
  margin-bottom: 0.4rem;
}

.login-btn {
  background: linear-gradient(
    135deg,
    rgb(var(--v-theme-primary)),
    rgb(var(--v-theme-primary-darken-1))
  );
  color: rgb(var(--v-theme-on-primary));
  font-family: 'Montserrat', sans-serif;
  font-weight: 700;
  font-size: 1rem;
  letter-spacing: 0.3px;
  box-shadow: 0 4px 20px rgba(var(--v-theme-primary), 0.35);
  transition: all 0.2s ease;
}

.login-btn:hover {
  box-shadow: 0 6px 28px rgba(var(--v-theme-primary), 0.55);
  transform: translateY(-1px);
}

/* ── Image Panel ── */
.image-panel {
  flex: 1;
  position: relative;
  display: none;
  background-image: url('https://images.unsplash.com/photo-1534438327276-14e5300c3a48');
  background-size: cover;
  background-position: center;
}

@media (min-width: 1024px) {
  .image-panel {
    display: block;
  }
}

.image-overlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(
    135deg,
    rgba(var(--v-theme-background), 0.75) 0%,
    rgba(var(--v-theme-background), 0.4) 100%
  );
}

.image-content {
  position: absolute;
  inset: 0;
  display: flex;
  align-items: flex-end;
  padding: 3rem;
}

.quote-card {
  background: rgba(var(--v-theme-background), 0.6);
  backdrop-filter: blur(12px);
  border: 1px solid rgba(var(--v-border-color), 0.08);
  border-radius: 16px;
  padding: 1.75rem 2rem;
  max-width: 420px;
}

.quote-text {
  font-family: 'Montserrat', sans-serif;
  font-size: 1.1rem;
  font-weight: 600;
  color: rgb(var(--v-theme-on-surface));
  line-height: 1.6;
  margin-bottom: 0.75rem;
}

.quote-author {
  font-size: 0.875rem;
  color: rgb(var(--v-theme-primary));
  font-weight: 500;
}
</style>
