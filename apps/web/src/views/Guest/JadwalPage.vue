<template>
  <v-app class="guest">
    <header class="guest-bar">
      <div class="guest-bar-inner">
        <router-link :to="{ name: 'login' }" class="brand">
          <BrandMark :size="24" />
          <span class="cond">Gym Management</span>
        </router-link>
        <v-btn class="presensi-btn" :to="{ name: 'login' }">Masuk</v-btn>
      </div>
    </header>

    <main class="guest-main">
      <h1 class="page-title">Jadwal kelas</h1>
      <p class="page-subtitle mb-4">
        Kelas yang berulang setiap minggu. Masuk sebagai member untuk booking.
      </p>
      <v-progress-linear v-if="loading" indeterminate color="primary" />
      <p v-else-if="jadwal.length === 0" class="app-empty">Belum ada jadwal.</p>
      <template v-for="(day, i) in days" :key="day.hari">
        <h2 class="app-day">
          {{ i === 0 && day.hari === today ? 'Hari ini' : namaHari(day.hari) }}
        </h2>
        <div v-for="(j, k) in day.items" :key="k" class="app-card">
          <div class="app-card-row">
            <span class="app-time">{{ jam(j.jam) }}</span>
            <div>
              <p class="app-card-title">{{ j.nama_kelas }}</p>
              <p class="app-card-meta">{{ j.nama_instruktur }}</p>
            </div>
            <span class="app-card-meta">{{ rupiah(j.tarif) }}</span>
          </div>
        </div>
      </template>
    </main>
  </v-app>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { jadwalUmum } from '@/api'
import { useResource } from '@/composables/useResource'
import { jam, rupiah } from '@/lib/format'
import { HARI, namaHari } from '@/lib/hari'
import type { JadwalPublik } from '@/api/types'
import BrandMark from '@/components/BrandMark.vue'

// The weekly schedule for guests, no login needed
const { data: jadwal, loading } = useResource<JadwalPublik[]>(() => jadwalUmum.publik(), [])

// The week starting today
const WEEK = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday']
const today = WEEK[new Date().getDay()] ?? 'monday'
const start = HARI.findIndex((h) => h.value === today)
const week = [...HARI.slice(start), ...HARI.slice(0, start)]

const days = computed(() =>
  week
    .map((h) => ({
      hari: h.value,
      items: jadwal.value
        .filter((j) => j.hari === h.value)
        .sort((a, b) => a.jam.localeCompare(b.jam)),
    }))
    .filter((d) => d.items.length > 0),
)
</script>

<style scoped>
.guest {
  min-height: 100vh;
  background: rgb(var(--v-theme-background));
  color: rgb(var(--v-theme-on-surface));
}

.guest-bar {
  position: sticky;
  top: 0;
  z-index: 5;
  background: rgb(var(--v-theme-rail));
  border-bottom: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
  padding-top: env(safe-area-inset-top);
}

.guest-bar-inner,
.guest-main {
  max-width: 640px;
  margin: 0 auto;
  padding: 12px 16px;
}

.guest-main {
  padding-top: 28px;
  padding-bottom: 48px;
}

.guest-bar-inner {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.brand {
  display: flex;
  align-items: center;
  gap: 8px;
  font-weight: 800;
  font-size: 1.25rem;
  color: rgb(var(--v-theme-on-surface));
  text-decoration: none;
}
</style>
