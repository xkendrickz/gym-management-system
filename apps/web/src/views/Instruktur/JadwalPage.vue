<template>
  <div>
    <p class="app-section-title">Jadwal mengajar 7 hari ke depan</p>
    <v-progress-linear v-if="loading" indeterminate color="primary" />
    <p v-else-if="sessions.length === 0" class="app-empty">Tidak ada jadwal mengajar.</p>
    <div v-for="s in sessions" :key="s.id_jadwal_harian" class="app-card">
      <div class="app-card-row">
        <div>
          <p class="app-card-title">{{ s.nama_kelas }}</p>
          <p class="app-card-meta">{{ hariTanggal(s.hari) }} · {{ jam(s.jam) }}</p>
          <p v-if="s.status_jadwal === SESSION.Digantikan" class="app-card-meta">
            Digantikan oleh {{ s.nama_instruktur_pengganti ?? '—' }}
          </p>
        </div>
        <span v-if="s.status_jadwal === SESSION.Libur" class="app-chip danger">Libur</span>
        <span v-else-if="s.status_jadwal === SESSION.Digantikan" class="app-chip muted"
          >Digantikan</span
        >
        <span v-else-if="s.hari <= today" class="app-chip muted">{{
          s.hari === today ? 'Hari ini' : ''
        }}</span>
        <v-btn
          v-else
          size="small"
          variant="outlined"
          color="primary"
          rounded="lg"
          @click="openIzin(s)"
        >
          Ajukan izin
        </v-btn>
      </div>
    </div>
    <p class="app-card-meta">Izin diajukan paling lambat H-1 dan menunggu konfirmasi MO.</p>

    <v-dialog v-model="dialog" max-width="480">
      <v-card class="form-card" rounded="xl">
        <v-card-title class="pt-5 px-5">Ajukan izin</v-card-title>
        <v-card-text class="px-5">
          <p v-if="selected" class="app-card-meta mb-6">
            {{ selected.nama_kelas }} · {{ hariTanggal(selected.hari) }} · {{ jam(selected.jam) }}
          </p>
          <v-textarea
            v-model="alasan"
            label="Alasan"
            variant="outlined"
            rows="3"
            auto-grow
            :error-messages="errors.detail_izin"
          />
        </v-card-text>
        <v-card-actions class="px-5 pb-5">
          <v-spacer />
          <v-btn variant="text" @click="dialog = false">Batal</v-btn>
          <v-btn class="save-btn" rounded="lg" :loading="busy === 'izin'" @click="kirimIzin"
            >Kirim</v-btn
          >
        </v-card-actions>
      </v-card>
    </v-dialog>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import api from '@/lib/axios'
import { apiError } from '@/lib/apiError'
import { useAuthStore } from '@/stores/auth'
import { useResource } from '@/composables/useApp'
import { hariIni, hariTanggal, jam } from '@/lib/format'
import { SESSION } from '@/lib/status'
import { useToast } from 'vue-toastification'
import type { Envelope, JadwalHarian } from '@/api/types'

// FR-SCH-04 the instructor's sessions; FR-LEV-01 leave for one of them, by H-1
const idInstruktur = useAuthStore().user?.id
const today = hariIni()
const toast = useToast()

const { data: sessions, loading } = useResource<JadwalHarian[]>(
  async () =>
    (
      await api.get<Envelope<JadwalHarian[]>>('/jadwalHarian', {
        params: { id_instruktur: idInstruktur },
      })
    ).data.data,
  [],
)

const dialog = ref(false)
const selected = ref<JadwalHarian | null>(null)
const alasan = ref('')
const errors = ref<Record<string, string[]>>({})
const busy = ref<string | null>(null)

function openIzin(s: JadwalHarian) {
  selected.value = s
  alasan.value = ''
  errors.value = {}
  dialog.value = true
}

async function kirimIzin() {
  if (!selected.value) return
  busy.value = 'izin'
  errors.value = {}
  try {
    const res = await api.post<Envelope<unknown>>('/izin', {
      id_jadwal_harian: selected.value.id_jadwal_harian,
      detail_izin: alasan.value,
    })
    toast.success(res.data.message, { timeout: 2500 })
    dialog.value = false
  } catch (e) {
    const body = apiError(e)
    if (body?.errors) errors.value = body.errors
    else toast.error(body?.message ?? 'Gagal mengajukan izin.', { timeout: 3500 })
  } finally {
    busy.value = null
  }
}
</script>
