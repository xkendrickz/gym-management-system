<template>
  <div>
    <div class="page-header">
      <div>
        <h1 class="page-title">Presensi instruktur</h1>
        <p class="page-subtitle">
          Jam mulai dan selesai kelas hari ini · {{ hariTanggal(hariIni()) }}. Catat setelah kelas
          selesai; jam yang salah hanya bisa dikoreksi hari ini.
        </p>
      </div>
    </div>

    <v-card class="table-card">
      <v-card-text class="pa-6">
        <div v-if="loading" class="d-flex justify-center pa-8">
          <v-progress-circular indeterminate color="primary" />
        </div>
        <div v-else class="table-wrapper">
          <table class="data-table stack-table">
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
                <td data-label="Jam">{{ jam(r.jam) }}</td>
                <td data-label="Kelas">{{ r.nama_kelas }}</td>
                <td data-label="Instruktur">{{ r.nama_instruktur ?? '—' }}</td>
                <template v-if="r.mulai_kelas && koreksi !== r.id_jadwal_harian">
                  <td data-label="Mulai">{{ jam(r.mulai_kelas) }}</td>
                  <td data-label="Selesai">{{ jam(r.selesai_kelas) }}</td>
                  <td data-label="Terlambat">
                    {{ r.terlambat_menit ? `${r.terlambat_menit} menit` : 'Tepat waktu' }}
                  </td>
                  <td>
                    <span class="status-badge status-active">Tercatat</span>
                    <v-btn
                      size="small"
                      variant="text"
                      class="ml-1"
                      :aria-label="`Koreksi ${r.nama_kelas}`"
                      @click="koreksi = r.id_jadwal_harian"
                    >
                      Koreksi
                    </v-btn>
                  </td>
                </template>
                <template v-else>
                  <td data-label="Mulai">
                    <input
                      v-model="form[r.id_jadwal_harian]!.mulai"
                      type="time"
                      class="time-input"
                      :aria-label="`Mulai ${r.nama_kelas}`"
                    />
                  </td>
                  <td data-label="Selesai">
                    <input
                      v-model="form[r.id_jadwal_harian]!.selesai"
                      type="time"
                      class="time-input"
                      :aria-label="`Selesai ${r.nama_kelas}`"
                    />
                  </td>
                  <td data-label="Terlambat">—</td>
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
                    <v-btn
                      v-if="koreksi === r.id_jadwal_harian"
                      size="small"
                      variant="text"
                      class="ml-1"
                      @click="batal(r)"
                    >
                      Batal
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
import { reactive, ref, watch } from 'vue'
import { presensiInstruktur } from '@/api'
import { useAction, useResource } from '@/composables/useResource'
import { hariIni, hariTanggal, jam } from '@/lib/format'
import type { SesiInstruktur } from '@/api/types'

// FR-ATT-04: MO records when each of today's sessions started and ended
const { data: rows, loading, load } = useResource<SesiInstruktur[]>(presensiInstruktur.list, [])
const form = reactive<Record<number, { mulai: string; selesai: string }>>({})
/** The session whose recorded times are being corrected */
const koreksi = ref<number | null>(null)

function isi(r: SesiInstruktur) {
  form[r.id_jadwal_harian] = {
    mulai: r.mulai_kelas ? jam(r.mulai_kelas) : '',
    selesai: r.selesai_kelas ? jam(r.selesai_kelas) : '',
  }
}

watch(rows, (list) => list.forEach(isi))

function batal(r: SesiInstruktur) {
  isi(r)
  koreksi.value = null
}

const { busy, act } = useAction()

async function simpan(r: SesiInstruktur) {
  const f = form[r.id_jadwal_harian]!
  const ok = await act(
    r.id_jadwal_harian,
    async () => {
      const jamKelas = { mulai_kelas: f.mulai, selesai_kelas: f.selesai }
      const res = r.mulai_kelas
        ? await presensiInstruktur.koreksi(r.id_jadwal_harian, jamKelas)
        : await presensiInstruktur.catat({ id_jadwal_harian: r.id_jadwal_harian, ...jamKelas })
      return res.message
    },
    'Gagal menyimpan presensi instruktur.',
  )
  if (!ok) return
  koreksi.value = null
  await load()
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
