<template>
  <div>
    <p class="app-card-meta mb-2">{{ hariTanggal(today) }}</p>
    <v-progress-linear v-if="loading" indeterminate color="primary" />
    <p v-else-if="sessions.length === 0" class="app-empty">Tidak ada kelas hari ini.</p>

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
          <p v-if="s.libur" class="app-card-meta">Kelas diliburkan</p>
          <p v-else-if="s.peserta.length === 0" class="app-card-meta">Belum ada peserta</p>
          <p v-else class="app-card-meta">
            {{ s.hadir }} dari {{ s.peserta.length }} peserta hadir
          </p>
        </div>
        <span v-if="s.libur" class="app-chip danger session-chip">Libur</span>
      </div>
      <div
        v-if="s.peserta.length > 0"
        class="session-bar"
        role="progressbar"
        :aria-valuenow="s.hadir"
        aria-valuemin="0"
        :aria-valuemax="s.peserta.length"
        aria-label="Peserta hadir"
      >
        <span :style="{ width: `${(s.hadir / s.peserta.length) * 100}%` }" />
      </div>
      <ul v-if="s.peserta.length > 0" class="home-panel row-list">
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
import { CLASS_BOOKING, SESSION } from '@/lib/status'
import { useAuthStore } from '@/stores/auth'
import type { JadwalHarian, PesertaKelas } from '@/api/types'

// FR-ATT-02: the sessions this instructor teaches today, with their participants
const idInstruktur = useAuthStore().user?.id
const today = hariIni()
const { busy, act } = useAction()

const { data: jadwal, loading: jadwalLoading } = useResource<JadwalHarian[]>(me.jadwal, [])
const { data: peserta, loading: pesertaLoading } = useResource<PesertaKelas[]>(me.peserta, [])
const loading = computed(() => jadwalLoading.value || pesertaLoading.value)

const sessions = computed(() =>
  jadwal.value
    .filter(
      (s) =>
        s.hari === today &&
        // A substitute teaches it instead
        (s.status_jadwal !== SESSION.Digantikan || s.id_instruktur_pengganti === idInstruktur),
    )
    .map((s) => {
      const list = peserta.value.filter((p) => p.id_jadwal_harian === s.id_jadwal_harian)
      return {
        id: s.id_jadwal_harian,
        nama_kelas: s.nama_kelas,
        jam: s.jam,
        libur: s.status_jadwal === SESSION.Libur,
        peserta: list,
        hadir: list.filter((p) => p.status === CLASS_BOOKING.Attended).length,
      }
    }),
)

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

.session-chip {
  margin-left: auto;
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
