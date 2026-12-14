<template>
  <div class="page-header">
    <h2 class="page-title">Izin Instruktur</h2>
    <p class="page-subtitle">Kelola pengajuan izin instruktur</p>
  </div>

  <div v-if="loading" class="d-flex justify-center pa-8">
    <v-progress-circular indeterminate color="primary" />
  </div>

  <template v-else>
    <!-- Confirmed -->
    <v-card class="table-card mb-4" rounded="xl">
      <v-card-text class="pa-6">
        <p class="section-label">✓ SUDAH DIPUTUSKAN</p>
        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>Instruktur</th>
                <th>Kelas</th>
                <th>Detail Izin</th>
                <th>Tanggal</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="confirmed.length === 0">
                <td colspan="5" class="empty-row">Tidak ada izin yang sudah diputuskan.</td>
              </tr>
              <tr v-for="item in confirmed" :key="item.id_izin">
                <td>{{ item.nama_instruktur }}</td>
                <td>{{ item.nama_kelas }} {{ jam(item.jam) }}</td>
                <td>{{ item.detail_izin }}</td>
                <td>{{ tanggal(item.tanggal_izin) }}</td>
                <td>
                  <span v-if="item.konfirmasi === 1" class="status-badge status-active"
                    >Dikonfirmasi</span
                  >
                  <span v-else class="status-badge status-pending">Ditolak</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </v-card-text>
    </v-card>

    <!-- Unconfirmed -->
    <v-card class="table-card" rounded="xl">
      <v-card-text class="pa-6">
        <p class="section-label">⏳ MENUNGGU KONFIRMASI</p>
        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>Instruktur</th>
                <th>Kelas</th>
                <th>Detail Izin</th>
                <th>Tanggal</th>
                <th>Pengganti</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="unconfirmed.length === 0">
                <td colspan="6" class="empty-row">Tidak ada pengajuan baru.</td>
              </tr>
              <tr v-for="item in unconfirmed" :key="item.id_izin">
                <td>{{ item.nama_instruktur }}</td>
                <td>{{ item.nama_kelas }} {{ jam(item.jam) }}</td>
                <td>{{ item.detail_izin }}</td>
                <td>{{ tanggal(item.tanggal_izin) }}</td>
                <td style="min-width: 180px">
                  <!-- Empty: the class is cancelled (Libur) and bookings are refunded -->
                  <v-select
                    v-model="pengganti[item.id_izin]"
                    :items="instruktur.filter((i) => i.id_instruktur !== item.id_instruktur)"
                    item-title="nama_instruktur"
                    item-value="id_instruktur"
                    placeholder="Libur"
                    clearable
                    variant="outlined"
                    density="compact"
                    color="primary"
                    hide-details
                  />
                </td>
                <td>
                  <v-btn
                    size="small"
                    rounded="lg"
                    class="konfirmasi-btn"
                    :loading="processingId === item.id_izin"
                    @click="konfirmasi(item.id_izin)"
                  >
                    Konfirmasi
                  </v-btn>
                  <v-btn
                    size="small"
                    rounded="lg"
                    variant="text"
                    color="red"
                    class="ml-1"
                    :disabled="processingId === item.id_izin"
                    @click="tolak(item.id_izin)"
                  >
                    Tolak
                  </v-btn>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </v-card-text>
    </v-card>
  </template>
</template>

<script setup lang="ts">
import type { Instruktur, Izin } from '@/api/types'
import { jam, tanggal } from '@/lib/format'
import { ref, computed, onMounted } from 'vue'
import { useToast } from 'vue-toastification'
import api from '@/lib/axios'
import { apiError } from '@/lib/apiError'

const toast = useToast()
const izin = ref<Izin[]>([])
const loading = ref(true)
const processingId = ref<number | null>(null)

const instruktur = ref<Instruktur[]>([])
const pengganti = ref<Record<number, number | null>>({})
const confirmed = computed(() => izin.value.filter((i) => i.konfirmasi !== 0))
const unconfirmed = computed(() => izin.value.filter((i) => i.konfirmasi === 0))

onMounted(async () => {
  try {
    // Every pending request, and the latest 50 decided ones
    const [pending, decided, ins] = await Promise.all([
      api.get('/izin', { params: { konfirmasi: '0', per_page: 100 } }),
      api.get('/izin', { params: { konfirmasi: '1,2', per_page: 50 } }),
      api.get('/instruktur', { params: { per_page: 100 } }),
    ])
    izin.value = [...pending.data.data, ...decided.data.data]
    instruktur.value = ins.data.data
  } catch {
    toast.error('Gagal memuat data.', { timeout: 2000 })
  } finally {
    loading.value = false
  }
})

async function konfirmasi(id: number) {
  processingId.value = id
  try {
    const idPengganti = pengganti.value[id] ?? null
    await api.put(`/izin/${id}`, { konfirmasi: 1, id_instruktur_pengganti: idPengganti })
    const item = izin.value.find((i) => i.id_izin === id)
    if (item) item.konfirmasi = 1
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
    await api.put(`/izin/${id}`, { konfirmasi: 2 })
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
