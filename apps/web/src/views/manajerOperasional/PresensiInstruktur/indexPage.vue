<template>
  <div>
    <div class="page-header">
      <div>
        <h1 class="page-title">Presensi instruktur</h1>
        <p class="page-subtitle">
          Tekan mulai dan selesai saat kelas berlangsung. Yang terlewat bisa diisi sampai 2 hari
          setelah kelas.
        </p>
      </div>
      <div class="quick-actions" role="group" aria-label="Tanggal">
        <v-btn
          v-for="(t, i) in pilihan"
          :key="t"
          :variant="t === tgl ? 'flat' : 'outlined'"
          :color="t === tgl ? 'secondary' : undefined"
          :aria-pressed="t === tgl"
          @click="tgl = t"
        >
          {{ ['Hari ini', 'Kemarin'][i] ?? hariTanggal(t) }}
        </v-btn>
      </div>
    </div>

    <v-card class="table-card">
      <v-card-text class="pa-6">
        <h2 class="section-label">{{ hariTanggal(tgl) }}</h2>
        <div v-if="loading && !rows.length" class="d-flex justify-center pa-8">
          <v-progress-circular indeterminate color="primary" />
        </div>
        <div v-else class="table-wrapper">
          <table class="data-table stack-table">
            <thead>
              <tr>
                <th>Jam</th>
                <th>Kelas</th>
                <th>Mulai</th>
                <th>Selesai</th>
                <th>Peserta</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="rows.length === 0">
                <td colspan="6" class="empty-row">Tidak ada kelas pada hari ini.</td>
              </tr>
              <tr v-for="r in rows" :key="r.id_jadwal_harian">
                <td data-label="Jam">{{ jam(r.jam) }}</td>
                <td data-label="Kelas">
                  <span>
                    {{ r.nama_kelas }}
                    <span class="row-meta d-block">{{ r.nama_instruktur ?? '—' }}</span>
                  </span>
                </td>
                <template v-if="ketik === r.id_jadwal_harian || harusDiketik(r)">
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
                </template>
                <template v-else>
                  <td data-label="Mulai">
                    <span>
                      {{ jam(r.mulai_kelas) }}
                      <span
                        v-if="r.mulai_kelas"
                        class="d-block"
                        :class="r.terlambat_menit ? 'text-warning' : 'row-meta'"
                      >
                        {{
                          r.terlambat_menit ? `Terlambat ${r.terlambat_menit} menit` : 'Tepat waktu'
                        }}
                      </span>
                    </span>
                  </td>
                  <td data-label="Selesai">
                    <span
                      v-if="r.mulai_kelas && !r.selesai_kelas"
                      class="status-badge status-pending"
                      >Berlangsung</span
                    >
                    <template v-else>{{ jam(r.selesai_kelas) }}</template>
                  </td>
                </template>
                <td data-label="Peserta">
                  <v-btn
                    v-if="r.jumlah_peserta"
                    size="small"
                    variant="text"
                    color="primary"
                    class="ml-n3"
                    :aria-label="`Peserta ${r.nama_kelas}`"
                    @click="lihatPeserta(r)"
                  >
                    {{ r.jumlah_hadir }} dari {{ r.jumlah_peserta }} hadir
                  </v-btn>
                  <span v-else class="row-meta">Tanpa booking</span>
                </td>
                <td>
                  <template v-if="ketik === r.id_jadwal_harian || harusDiketik(r)">
                    <v-btn
                      size="small"
                      rounded="lg"
                      class="presensi-btn"
                      :loading="busy === r.id_jadwal_harian"
                      :disabled="!lengkap(r)"
                      @click="simpan(r)"
                    >
                      Simpan
                    </v-btn>
                    <v-btn
                      v-if="ketik === r.id_jadwal_harian"
                      size="small"
                      variant="text"
                      class="ml-1"
                      @click="batal(r)"
                    >
                      Batal
                    </v-btn>
                  </template>
                  <template v-else>
                    <v-btn
                      v-if="!r.mulai_kelas"
                      size="small"
                      rounded="lg"
                      class="presensi-btn"
                      :loading="busy === r.id_jadwal_harian"
                      :disabled="sekarang < r.mulai_dari"
                      @click="mulai(r)"
                    >
                      Mulai sekarang
                    </v-btn>
                    <v-btn
                      v-else-if="!r.selesai_kelas"
                      size="small"
                      rounded="lg"
                      class="presensi-btn"
                      :loading="busy === r.id_jadwal_harian"
                      @click="selesai(r)"
                    >
                      Selesai sekarang
                    </v-btn>
                    <v-btn
                      v-if="r.mulai_kelas && r.bisa_diisi"
                      size="small"
                      variant="text"
                      class="ml-1"
                      :aria-label="`Koreksi ${r.nama_kelas}`"
                      @click="ketik = r.id_jadwal_harian"
                    >
                      Koreksi
                    </v-btn>
                    <span
                      v-if="!r.mulai_kelas && sekarang < r.mulai_dari"
                      class="row-meta d-block mt-1"
                    >
                      Bisa dimulai pukul {{ r.mulai_dari }}
                    </span>
                    <span v-if="r.selesai_kelas && r.dicatat_oleh" class="row-meta d-block">
                      Dicatat {{ r.dicatat_oleh }}{{ susulan(r) }}
                    </span>
                  </template>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </v-card-text>
    </v-card>

    <PesertaDialog v-model:sesi="sesi" :catat="sesiMulai" @tercatat="load" />
  </div>
</template>

<script setup lang="ts">
import { computed, onScopeDispose, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { presensiInstruktur } from '@/api'
import type { SesiInstruktur } from '@/api/types'
import PesertaDialog, { type Sesi } from '@/components/PesertaDialog.vue'
import { useAction, useResource } from '@/composables/useResource'
import { hariIni, hariTanggal, jam } from '@/lib/format'
import { jamSekarang } from '@/lib/today'

// FR-ATT-04 and FR-ATT-07: the MO starts and ends each class with one tap,
// and types the times of one that was missed, up to two days later
const route = useRoute()
const router = useRouter()

const pilihan = [0, -1, -2].map((n) => hariIni(n))
const tgl = computed({
  get: () => {
    const t = String(route.query.tgl ?? '')
    return pilihan.includes(t) ? t : pilihan[0]!
  },
  set: (t) => router.replace({ query: { tgl: t === pilihan[0] ? undefined : t } }),
})

const {
  data: rows,
  loading,
  load,
} = useResource<SesiInstruktur[]>(() => presensiInstruktur.list({ tanggal: tgl.value }), [])
watch(tgl, () => {
  ketik.value = null
  load()
})

// The buttons open and close with the clock while the page stays open
const sekarang = ref(jamSekarang())
const timer = setInterval(() => (sekarang.value = jamSekarang()), 15_000)
onScopeDispose(() => clearInterval(timer))

const form = reactive<Record<number, { mulai: string; selesai: string }>>({})
/** The session whose recorded times are being corrected */
const ketik = ref<number | null>(null)

function isi(r: SesiInstruktur) {
  form[r.id_jadwal_harian] = {
    mulai: r.mulai_kelas ? jam(r.mulai_kelas) : '',
    selesai: r.selesai_kelas ? jam(r.selesai_kelas) : '',
  }
}
watch(rows, (list) => list.forEach(isi))

const diHariIni = (r: SesiInstruktur) => r.hari === pilihan[0]
/** Too late for "now" to be the right time: the times are typed */
const harusDiketik = (r: SesiInstruktur) =>
  !r.selesai_kelas &&
  r.bisa_diisi &&
  (!diHariIni(r) || (!r.mulai_kelas && sekarang.value >= r.mulai_sampai))

/** Today the end may stay empty: the class is still running */
const lengkap = (r: SesiInstruktur) => {
  const f = form[r.id_jadwal_harian]!
  return !!f.mulai && (!!f.selesai || (diHariIni(r) && !!r.mulai_kelas && !r.selesai_kelas))
}

function batal(r: SesiInstruktur) {
  isi(r)
  ketik.value = null
}

const { busy, act } = useAction()

async function kirim(r: SesiInstruktur, action: () => Promise<{ message: string }>) {
  const ok = await act(
    r.id_jadwal_harian,
    async () => (await action()).message,
    'Gagal menyimpan presensi instruktur.',
  )
  if (!ok) return
  ketik.value = null
  await load()
}

const mulai = (r: SesiInstruktur) => kirim(r, () => presensiInstruktur.mulai(r.id_jadwal_harian))
const selesai = (r: SesiInstruktur) =>
  kirim(r, () => presensiInstruktur.selesai(r.id_jadwal_harian))

function simpan(r: SesiInstruktur) {
  const f = form[r.id_jadwal_harian]!
  return kirim(r, () =>
    r.mulai_kelas
      ? presensiInstruktur.koreksi(r.id_jadwal_harian, {
          mulai_kelas: f.mulai,
          selesai_kelas: f.selesai || null,
        })
      : presensiInstruktur.catat({
          id_jadwal_harian: r.id_jadwal_harian,
          mulai_kelas: f.mulai,
          selesai_kelas: f.selesai,
        }),
  )
}

/** Said when the row was filled in after the class day */
const susulan = (r: SesiInstruktur) =>
  r.dicatat_pada && r.dicatat_pada.slice(0, 10) !== r.hari ? `, ${hariTanggal(r.dicatat_pada)}` : ''

const sesi = ref<Sesi | null>(null)
const sesiMulai = ref(false)
function lihatPeserta(r: SesiInstruktur) {
  sesiMulai.value = !diHariIni(r) || jam(r.jam) <= jamSekarang()
  sesi.value = r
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
