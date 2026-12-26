<template>
  <div class="page-header">
    <h1 class="page-title">Izin instruktur</h1>
    <p class="page-subtitle">Tunjuk instruktur pengganti, liburkan kelasnya, atau tolak izinnya.</p>
  </div>

  <div v-if="loading" class="d-flex justify-center pa-8">
    <v-progress-circular indeterminate color="primary" />
  </div>

  <template v-else>
    <v-card class="table-card mb-4">
      <v-card-text class="pa-6">
        <h2 class="section-label">Menunggu konfirmasi</h2>
        <p v-if="unconfirmed.length === 0" class="home-empty">Tidak ada pengajuan baru.</p>
        <ul v-else class="row-list">
          <li v-for="item in unconfirmed" :key="item.id_izin" class="izin">
            <div class="izin-info">
              <p class="font-weight-bold ma-0">{{ item.nama_instruktur }}</p>
              <p class="row-meta ma-0">
                {{ item.nama_kelas }} · {{ hariTanggal(item.tanggal_izin) }} {{ jam(item.jam) }} ·
                {{ jumlahBooking(item) }}
              </p>
              <p class="mt-2 mb-0">{{ item.detail_izin }}</p>
              <v-btn
                v-if="item.jumlah_booking"
                size="small"
                variant="text"
                color="primary"
                class="mt-1 ml-n3"
                @click="lihatPeserta(item)"
              >
                Lihat peserta
              </v-btn>
            </div>
            <div class="izin-aksi">
              <v-btn
                class="konfirmasi-btn"
                :disabled="processingId === item.id_izin"
                @click="buka(item, 'pengganti')"
              >
                Tunjuk pengganti
              </v-btn>
              <v-btn
                variant="outlined"
                :disabled="processingId === item.id_izin"
                @click="buka(item, 'libur')"
              >
                Liburkan kelas
              </v-btn>
              <v-btn
                variant="text"
                color="error"
                :loading="processingId === item.id_izin && !dialog"
                @click="tolak(item.id_izin)"
              >
                Tolak
              </v-btn>
            </div>
          </li>
        </ul>
      </v-card-text>
    </v-card>

    <v-card class="table-card">
      <v-card-text class="pa-6">
        <h2 class="section-label">Sudah diputuskan</h2>
        <div class="table-wrapper">
          <table class="data-table stack-table">
            <thead>
              <tr>
                <th>Instruktur</th>
                <th>Kelas</th>
                <th>Detail izin</th>
                <th>Tanggal</th>
                <th>Status</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="confirmed.length === 0">
                <td colspan="6" class="empty-row">Tidak ada izin yang sudah diputuskan.</td>
              </tr>
              <tr v-for="item in confirmed" :key="item.id_izin">
                <td data-label="Instruktur">{{ item.nama_instruktur }}</td>
                <td data-label="Kelas">{{ item.nama_kelas }} {{ jam(item.jam) }}</td>
                <td data-label="Detail izin">{{ item.detail_izin }}</td>
                <td data-label="Tanggal">{{ tanggal(item.tanggal_izin) }}</td>
                <td data-label="Status">
                  <span v-if="item.konfirmasi === 1" class="status-badge status-active"
                    >Dikonfirmasi</span
                  >
                  <span v-else class="status-badge status-pending">Ditolak</span>
                </td>
                <td>
                  <v-btn size="small" variant="outlined" rounded="lg" @click="lihatPeserta(item)">
                    Peserta
                  </v-btn>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </v-card-text>
    </v-card>
  </template>

  <PesertaDialog v-model:sesi="sesi" />

  <!-- A decision is final, so confirm it first -->
  <ConfirmDialog
    v-if="target"
    v-model="dialog"
    :title="
      pilihan === 'libur' ? `Liburkan ${target.nama_kelas}?` : `Pengganti ${target.nama_instruktur}`
    "
    :confirm-label="pilihan === 'libur' ? 'Ya, liburkan' : 'Tunjuk pengganti'"
    :danger="pilihan === 'libur'"
    :loading="processingId === target.id_izin"
    @confirm="setujui"
  >
    <InfoRow label="Kelas" :value="target.nama_kelas ?? '—'" />
    <InfoRow label="Waktu" :value="`${hariTanggal(target.tanggal_izin)} ${jam(target.jam)}`" />
    <InfoRow label="Peserta" :value="jumlahBooking(target)" />
    <p v-if="pilihan === 'libur'" class="dialog-subtitle pt-4">
      Semua booking kelas ini dibatalkan dan depositnya dikembalikan. Kelas yang sudah diliburkan
      tidak bisa dibuka lagi.
    </p>
    <div v-else class="mt-4">
      <label class="field-label" for="f-pengganti">Instruktur pengganti</label>
      <v-select
        id="f-pengganti"
        v-model="pengganti"
        :items="instruktur.filter((i) => i.id_instruktur !== target?.id_instruktur)"
        item-title="nama_instruktur"
        item-value="id_instruktur"
        placeholder="Pilih instruktur"
        :error-messages="errorPengganti"
      />
    </div>
    <p class="dialog-subtitle pt-4">Instruktur dan member yang booking diberi tahu di aplikasi.</p>
  </ConfirmDialog>
</template>

<script setup lang="ts">
import type { Instruktur, Izin } from '@/api/types'
import { hariTanggal, jam, tanggal } from '@/lib/format'
import { ref, computed, onMounted, watch } from 'vue'
import { useToast } from 'vue-toastification'
import { instruktur as instrukturApi, izin as izinApi } from '@/api'
import { apiError } from '@/lib/apiError'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import InfoRow from '@/components/InfoRow.vue'
import PesertaDialog, { type Sesi } from '@/components/PesertaDialog.vue'

const toast = useToast()
const izin = ref<Izin[]>([])
const loading = ref(true)
const processingId = ref<number | null>(null)

const instruktur = ref<Instruktur[]>([])

// The request being approved, and how: with a substitute or by cancelling the class
const dialog = ref(false)
const target = ref<Izin | null>(null)
const pilihan = ref<'pengganti' | 'libur'>('pengganti')
const pengganti = ref<number | null>(null)
const errorPengganti = ref('')
watch(pengganti, () => (errorPengganti.value = ''))

// Who to call about the change, also after the class was cancelled
const sesi = ref<Sesi | null>(null)
const lihatPeserta = (i: Izin) => (sesi.value = { ...i, hari: i.tanggal_izin })

const jumlahBooking = (i: Izin) =>
  i.jumlah_booking ? `${i.jumlah_booking} member sudah booking` : 'belum ada booking'

const confirmed = computed(() => izin.value.filter((i) => i.konfirmasi !== 0))
const unconfirmed = computed(() => izin.value.filter((i) => i.konfirmasi === 0))

onMounted(async () => {
  try {
    // Every pending request, and the latest 50 decided ones
    const [pending, decided, ins] = await Promise.all([
      izinApi.list({ konfirmasi: '0', per_page: 100 }),
      izinApi.list({ konfirmasi: '1,2', per_page: 50 }),
      instrukturApi.all(),
    ])
    izin.value = [...pending.items, ...decided.items]
    instruktur.value = ins
  } catch {
    toast.error('Gagal memuat data.', { timeout: 2000 })
  } finally {
    loading.value = false
  }
})

function buka(item: Izin, cara: 'pengganti' | 'libur') {
  target.value = item
  pilihan.value = cara
  pengganti.value = null
  errorPengganti.value = ''
  dialog.value = true
}

async function setujui() {
  const item = target.value
  if (!item) return
  const idPengganti = pilihan.value === 'libur' ? null : pengganti.value
  if (pilihan.value === 'pengganti' && !idPengganti) {
    errorPengganti.value = 'Pilih instruktur pengganti.'
    return
  }
  processingId.value = item.id_izin
  try {
    await izinApi.putuskan(item.id_izin, { konfirmasi: 1, id_instruktur_pengganti: idPengganti })
    item.konfirmasi = 1
    dialog.value = false
    toast.success(
      idPengganti ? 'Izin dikonfirmasi, kelas digantikan.' : 'Izin dikonfirmasi, kelas diliburkan.',
      { timeout: 2000 },
    )
  } catch (e) {
    toast.error(apiError(e)?.message ?? 'Gagal konfirmasi izin.', { timeout: 3000 })
  } finally {
    processingId.value = null
  }
}

async function tolak(id: number) {
  processingId.value = id
  try {
    await izinApi.putuskan(id, { konfirmasi: 2 })
    const item = izin.value.find((i) => i.id_izin === id)
    if (item) item.konfirmasi = 2
    toast.success('Izin ditolak.', { timeout: 2000 })
  } catch (e) {
    toast.error(apiError(e)?.message ?? 'Gagal menolak izin.', { timeout: 3000 })
  } finally {
    processingId.value = null
  }
}
</script>

<style scoped>
.row-list li.izin {
  align-items: flex-start;
  flex-wrap: wrap;
  padding-inline: 0;
}

.izin-info {
  flex: 1 1 280px;
  min-width: 0;
  overflow-wrap: anywhere;
}

.izin-aksi {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}
</style>
