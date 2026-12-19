<template>
  <div>
    <p class="app-card-meta mb-2">{{ hariTanggal(today) }}</p>
    <v-progress-linear v-if="loading" indeterminate color="primary" />
    <p v-else-if="sessions.length === 0" class="app-empty">Tidak ada peserta kelas hari ini.</p>

    <section
      v-for="s in sessions"
      :key="s.id"
      class="session"
      :aria-label="`${s.nama_kelas} ${jam(s.jam)}`"
    >
      <div class="session-head">
        <span class="session-time cond num">{{ jam(s.jam) }}</span>
        <div class="session-info">
          <h2 class="app-card-title">{{ s.nama_kelas }}</h2>
          <p class="app-card-meta">{{ s.hadir }} dari {{ s.peserta.length }} peserta hadir</p>
        </div>
      </div>
      <div
        class="session-bar"
        role="progressbar"
        :aria-valuenow="s.hadir"
        aria-valuemin="0"
        :aria-valuemax="s.peserta.length"
        aria-label="Peserta hadir"
      >
        <span :style="{ width: `${(s.hadir / s.peserta.length) * 100}%` }" />
      </div>
      <ul class="home-panel row-list">
        <li v-for="p in s.peserta" :key="p.id_booking_kelas">
          <span class="row-main">
            <span class="row-title">{{ p.nama_member }}</span>
            <span class="row-meta">{{ p.jenis === 'paket' ? 'Paket' : 'Reguler' }}</span>
          </span>
          <span v-if="p.status === CLASS_BOOKING.Attended" class="app-chip success">Hadir</span>
          <v-btn
            v-else
            class="presensi-btn"
            :loading="busy === p.id_booking_kelas"
            @click="hadir(p)"
          >
            Hadir
          </v-btn>
        </li>
      </ul>
    </section>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { me, presensiKelas } from '@/api'
import { useAction, useResource } from '@/composables/useResource'
import { hariIni, hariTanggal, jam } from '@/lib/format'
import { CLASS_BOOKING } from '@/lib/status'
import type { PesertaKelas } from '@/api/types'

// FR-ATT-02: today's participants of the sessions this instructor teaches
const today = hariIni()
const { busy, act } = useAction()

const { data: peserta, loading } = useResource<PesertaKelas[]>(me.peserta, [])

const sessions = computed(() => {
  const byId = new Map<number, PesertaKelas[]>()
  for (const p of peserta.value)
    byId.set(p.id_jadwal_harian, [...(byId.get(p.id_jadwal_harian) ?? []), p])
  return [...byId].map(([id, list]) => ({
    id,
    nama_kelas: list[0]!.nama_kelas,
    jam: list[0]!.jam,
    peserta: list,
    hadir: list.filter((p) => p.status === CLASS_BOOKING.Attended).length,
  }))
})

async function hadir(p: PesertaKelas) {
  const ok = await act(
    p.id_booking_kelas,
    async () => {
      return (await presensiKelas.mark(p.id_booking_kelas)).message
    },
    'Gagal mencatat presensi.',
  )
  if (ok) p.status = CLASS_BOOKING.Attended
}
</script>

<style scoped>
.session {
  margin-bottom: 24px;
}

.session-head {
  display: flex;
  align-items: center;
  gap: 14px;
  margin-bottom: 10px;
}

.session-time {
  font-size: 2.75rem;
  font-weight: 800;
  line-height: 1;
}

.session-info {
  min-width: 0;
}

.session-bar {
  height: 4px;
  border-radius: 2px;
  background: rgb(var(--v-theme-surface-variant));
  margin-bottom: 10px;
  overflow: hidden;
}

.session-bar span {
  display: block;
  height: 100%;
  background: rgb(var(--v-theme-primary));
}
</style>
