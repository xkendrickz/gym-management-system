<template>
  <div>
    <p class="app-section-title">Kelas hari ini · {{ hariTanggal(today) }}</p>
    <v-progress-linear v-if="loading" indeterminate color="primary" />
    <p v-else-if="sessions.length === 0" class="app-empty">Tidak ada peserta kelas hari ini.</p>

    <div v-for="s in sessions" :key="s.id" class="session">
      <div class="session-head">
        <p class="app-card-title">{{ s.nama_kelas }}</p>
        <span class="app-chip muted"
          >{{ jam(s.jam) }} · {{ s.hadir }}/{{ s.peserta.length }} hadir</span
        >
      </div>
      <div v-for="p in s.peserta" :key="p.id_booking_kelas" class="app-card">
        <div class="app-card-row">
          <div>
            <p class="app-card-title">{{ p.nama_member }}</p>
            <p class="app-card-meta">{{ p.jenis === 'paket' ? 'Paket' : 'Reguler' }}</p>
          </div>
          <span v-if="p.status === CLASS_BOOKING.Attended" class="app-chip success">Hadir</span>
          <v-btn
            v-else
            size="small"
            rounded="lg"
            class="presensi-btn"
            :loading="busy === p.id_booking_kelas"
            @click="hadir(p)"
          >
            Hadir
          </v-btn>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import api from '@/lib/axios'
import { useAction, useResource } from '@/composables/useApp'
import { hariIni, hariTanggal, jam } from '@/lib/format'
import { CLASS_BOOKING } from '@/lib/status'
import type { Envelope, PesertaKelas } from '@/api/types'

// FR-ATT-02: today's participants of the sessions this instructor teaches
const today = hariIni()
const { busy, act } = useAction()

const { data: peserta, loading } = useResource<PesertaKelas[]>(
  async () => (await api.get<Envelope<PesertaKelas[]>>('/me/peserta')).data.data,
  [],
)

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
      const res = await api.put<Envelope<null>>(`/presensiKelas/${p.id_booking_kelas}`)
      return res.data.message
    },
    'Gagal mencatat presensi.',
  )
  if (ok) p.status = CLASS_BOOKING.Attended
}
</script>

<style scoped>
.session {
  margin-bottom: 18px;
}

.session-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 8px;
}
</style>
