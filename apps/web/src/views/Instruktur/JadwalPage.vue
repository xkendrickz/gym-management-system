<template>
  <div>
    <p class="app-card-meta mb-2">
      Jadwal mengajar 7 hari ke depan. Izin diajukan paling lambat H-1 dan menunggu konfirmasi MO.
    </p>
    <v-progress-linear v-if="loading" indeterminate color="primary" />
    <p v-else-if="sessions.length === 0" class="app-empty">Tidak ada jadwal mengajar.</p>
    <template v-for="day in days" :key="day.hari">
      <h2 class="app-day">{{ day.hari === today ? 'Hari ini' : hariTanggal(day.hari) }}</h2>
      <div v-for="s in day.sessions" :key="s.id_jadwal_harian" class="app-card">
        <div class="app-card-row">
          <span class="app-time">{{ jam(s.jam) }}</span>
          <div>
            <p class="app-card-title">{{ s.nama_kelas }}</p>
            <p v-if="s.status_jadwal === SESSION.Digantikan" class="app-card-meta">
              Digantikan oleh {{ s.nama_instruktur_pengganti ?? '—' }}
            </p>
          </div>
          <span v-if="s.status_jadwal === SESSION.Libur" class="app-chip danger">Libur</span>
          <span v-else-if="s.status_jadwal === SESSION.Digantikan" class="app-chip muted"
            >Digantikan</span
          >
          <v-btn v-else-if="s.hari > today" variant="outlined" @click="openIzin(s)">
            Ajukan izin
          </v-btn>
        </div>
      </div>
    </template>

    <v-dialog v-model="dialog" max-width="480">
      <v-card class="form-card">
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
          <v-btn class="save-btn" :loading="busy === 'izin'" @click="kirimIzin">Kirim</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { izin, jadwalHarian } from '@/api'
import { apiError } from '@/lib/apiError'
import { useAuthStore } from '@/stores/auth'
import { useResource } from '@/composables/useResource'
import { hariIni, hariTanggal, jam } from '@/lib/format'
import { SESSION } from '@/lib/status'
import { useToast } from 'vue-toastification'
import type { JadwalHarian } from '@/api/types'

// FR-SCH-04 the instructor's sessions; FR-LEV-01 leave for one of them, by H-1
const idInstruktur = useAuthStore().user?.id
const today = hariIni()
const toast = useToast()

const { data: sessions, loading } = useResource<JadwalHarian[]>(
  async () => jadwalHarian.list({ id_instruktur: idInstruktur }),
  [],
)

const days = computed(() => {
  const byDay = new Map<string, JadwalHarian[]>()
  for (const s of sessions.value) byDay.set(s.hari, [...(byDay.get(s.hari) ?? []), s])
  return [...byDay].map(([hari, list]) => ({ hari, sessions: list }))
})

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
    const res = await izin.ajukan({
      id_jadwal_harian: selected.value.id_jadwal_harian,
      detail_izin: alasan.value,
    })
    toast.success(res.message, { timeout: 2500 })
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
