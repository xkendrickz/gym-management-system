<template>
  <div>
    <div class="page-header">
      <div>
        <h2 class="page-title">Presensi Instruktur</h2>
        <p class="page-subtitle">
          Jam mulai dan selesai kelas hari ini · {{ hariTanggal(hariIni()) }}. Sekali disimpan tidak
          bisa diubah.
        </p>
      </div>
    </div>

    <v-card class="table-card" rounded="xl">
      <v-card-text class="pa-6">
        <div v-if="loading" class="d-flex justify-center pa-8">
          <v-progress-circular indeterminate color="primary" />
        </div>
        <div v-else class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>Jam</th>
                <th>Kelas</th>
                <th>Instruktur</th>
                <th>Mulai</th>
                <th>Selesai</th>
                <th>Terlambat</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="rows.length === 0">
                <td colspan="7" class="empty-row">Tidak ada kelas hari ini.</td>
              </tr>
              <tr v-for="r in rows" :key="r.id_jadwal_harian">
                <td>{{ jam(r.jam) }}</td>
                <td>{{ r.nama_kelas }}</td>
                <td>{{ r.nama_instruktur ?? '—' }}</td>
                <template v-if="r.mulai_kelas">
                  <td>{{ jam(r.mulai_kelas) }}</td>
                  <td>{{ jam(r.selesai_kelas) }}</td>
                  <td>{{ r.terlambat_menit ? `${r.terlambat_menit} menit` : 'Tepat waktu' }}</td>
                  <td><span class="status-badge status-active">Tercatat</span></td>
                </template>
                <template v-else>
                  <td>
                    <input
                      v-model="form[r.id_jadwal_harian]!.mulai"
                      type="time"
                      class="time-input"
                      :aria-label="`Mulai ${r.nama_kelas}`"
                    />
                  </td>
                  <td>
                    <input
                      v-model="form[r.id_jadwal_harian]!.selesai"
                      type="time"
                      class="time-input"
                      :aria-label="`Selesai ${r.nama_kelas}`"
                    />
                  </td>
                  <td>—</td>
                  <td>
                    <v-btn
                      size="small"
                      rounded="lg"
                      class="presensi-btn"
                      :loading="busy === r.id_jadwal_harian"
                      :disabled="
                        !form[r.id_jadwal_harian]!.mulai || !form[r.id_jadwal_harian]!.selesai
                      "
                      @click="simpan(r)"
                    >
                      Simpan
                    </v-btn>
                  </td>
                </template>
              </tr>
            </tbody>
          </table>
        </div>
      </v-card-text>
    </v-card>
  </div>
</template>

<script setup lang="ts">
import { reactive, watch } from 'vue'
import api from '@/lib/axios'
import { useAction, useResource } from '@/composables/useApp'
import { hariIni, hariTanggal, jam } from '@/lib/format'
import type { Envelope, SesiInstruktur } from '@/api/types'

// FR-ATT-04: MO records when each of today's sessions started and ended
const {
  data: rows,
  loading,
  load,
} = useResource<SesiInstruktur[]>(
  async () => (await api.get<Envelope<SesiInstruktur[]>>('/presensiInstruktur')).data.data,
  [],
)
const form = reactive<Record<number, { mulai: string; selesai: string }>>({})
watch(rows, (list) => {
  for (const r of list) {
    form[r.id_jadwal_harian] = {
      mulai: r.mulai_kelas ? jam(r.mulai_kelas) : '',
      selesai: r.selesai_kelas ? jam(r.selesai_kelas) : '',
    }
  }
})

const { busy, act } = useAction()

async function simpan(r: SesiInstruktur) {
  const f = form[r.id_jadwal_harian]!
  const ok = await act(
    r.id_jadwal_harian,
    async () => {
      const res = await api.post<Envelope<unknown>>('/presensiInstruktur', {
        id_jadwal_harian: r.id_jadwal_harian,
        mulai_kelas: f.mulai,
        selesai_kelas: f.selesai,
      })
      return res.data.message
    },
    'Gagal menyimpan presensi instruktur.',
  )
  if (ok) await load()
}
</script>

<style scoped>
.time-input {
  background: rgb(var(--v-theme-surface-light));
  color: rgb(var(--v-theme-on-surface));
  border: 1px solid rgba(var(--v-border-color), 0.12);
  border-radius: 8px;
  padding: 6px 8px;
  color-scheme: dark;
}
</style>
