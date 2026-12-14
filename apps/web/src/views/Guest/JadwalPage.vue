<template>
  <v-app class="guest">
    <header class="guest-bar">
      <div class="guest-bar-inner">
        <div class="brand">
          <v-icon color="primary" size="22">mdi-dumbbell</v-icon>
          <span>Jadwal Kelas</span>
        </div>
        <v-btn size="small" rounded="lg" class="presensi-btn" :to="{ name: 'login' }">Login</v-btn>
      </div>
    </header>

    <main class="guest-main">
      <p class="app-card-meta mb-2">Jadwal kelas mingguan. Login sebagai member untuk booking.</p>
      <v-progress-linear v-if="loading" indeterminate color="primary" />
      <p v-else-if="jadwal.length === 0" class="app-empty">Belum ada jadwal.</p>
      <template v-for="day in days" :key="day.hari">
        <p class="app-section-title">{{ namaHari(day.hari) }}</p>
        <div v-for="(j, i) in day.items" :key="i" class="app-card">
          <div class="app-card-row">
            <div>
              <p class="app-card-title">{{ j.nama_kelas }}</p>
              <p class="app-card-meta">{{ jam(j.jam) }} · {{ j.nama_instruktur }}</p>
            </div>
            <span class="app-chip">{{ rupiah(j.tarif) }}</span>
          </div>
        </div>
      </template>
    </main>
  </v-app>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import api from '@/lib/axios'
import { useResource } from '@/composables/useApp'
import { jam, rupiah } from '@/lib/format'
import { HARI, namaHari } from '@/lib/hari'
import type { Envelope, JadwalPublik } from '@/api/types'

// The weekly schedule for guests, no login needed
const { data: jadwal, loading } = useResource<JadwalPublik[]>(
  async () => (await api.get<Envelope<JadwalPublik[]>>('/jadwalUmum/publik')).data.data,
  [],
)

const days = computed(() =>
  HARI.map((h) => ({
    hari: h.value,
    items: jadwal.value
      .filter((j) => j.hari === h.value)
      .sort((a, b) => a.jam.localeCompare(b.jam)),
  })).filter((d) => d.items.length > 0),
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
  background: rgba(10, 10, 10, 0.92);
  border-bottom: 1px solid rgba(var(--v-border-color), 0.06);
  padding-top: env(safe-area-inset-top);
}

.guest-bar-inner,
.guest-main {
  max-width: 640px;
  margin: 0 auto;
  padding: 12px 16px;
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
  font-family: 'Montserrat', sans-serif;
  font-weight: 800;
}
</style>
