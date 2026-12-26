<template>
  <div class="page-header">
    <div>
      <h1 class="page-title">Jadwal harian</h1>
      <p class="page-subtitle">
        Jadwal kelas 7 hari ke depan, dilengkapi otomatis tiap malam dari jadwal umum. Setelah
        menambah jadwal umum, tekan tombol di samping agar kelasnya langsung muncul.
      </p>
    </div>
    <div class="header-tools">
      <v-text-field
        v-model="search"
        aria-label="Cari"
        prepend-inner-icon="mdi-magnify"
        placeholder="Cari kelas…"
        variant="outlined"
        density="compact"
        hide-details
      />
      <v-btn
        :loading="generating"
        rounded="lg"
        class="generate-btn"
        prepend-icon="mdi-refresh"
        @click="generate"
      >
        Buat jadwal 7 hari
      </v-btn>
    </div>
  </div>

  <div v-if="loading" class="d-flex justify-center pa-8">
    <v-progress-circular indeterminate color="primary" />
  </div>

  <template v-else>
    <v-card class="table-card mb-4">
      <v-card-text class="pa-6">
        <h2 class="section-label">Kelas pagi</h2>
        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>Tanggal</th>
                <th>Jam</th>
                <th>Kelas</th>
                <th>Instruktur</th>
                <th>Status</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="morningRows.length === 0">
                <td colspan="6" class="empty-row">Tidak ada jadwal.</td>
              </tr>
              <tr v-for="item in morningRows" :key="item.id_jadwal_harian">
                <td>{{ formatDay(item.hari) }}</td>
                <td>{{ jam(item.jam) }}</td>
                <td>{{ item.nama_kelas }}</td>
                <td>
                  {{ item.nama_instruktur }}
                  <div v-if="item.status_jadwal === 2" class="text-caption text-grey">
                    menggantikan {{ item.nama_instruktur_jadwal }}
                  </div>
                </td>
                <td>
                  <span
                    v-if="item.label_status"
                    :class="[
                      'status-badge',
                      item.status_jadwal === 1 ? 'status-libur' : 'status-diganti',
                    ]"
                    :title="item.keterangan ?? ''"
                  >
                    {{ item.label_status }}
                  </span>
                  <span v-else class="status-badge status-active">Aktif</span>
                </td>
                <td>
                  <div class="action-btns">
                    <v-btn
                      aria-label="Ubah"
                      :to="{ name: 'mo.jadwalHarian.edit', params: { id: item.id_jadwal_harian } }"
                      icon
                      variant="text"
                      color="soft"
                      size="small"
                    >
                      <v-icon size="18">mdi-pencil</v-icon>
                    </v-btn>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </v-card-text>
    </v-card>

    <v-card class="table-card">
      <v-card-text class="pa-6">
        <h2 class="section-label">Kelas sore</h2>
        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>Tanggal</th>
                <th>Jam</th>
                <th>Kelas</th>
                <th>Instruktur</th>
                <th>Status</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="eveningRows.length === 0">
                <td colspan="6" class="empty-row">Tidak ada jadwal.</td>
              </tr>
              <tr v-for="item in eveningRows" :key="item.id_jadwal_harian">
                <td>{{ formatDay(item.hari) }}</td>
                <td>{{ jam(item.jam) }}</td>
                <td>{{ item.nama_kelas }}</td>
                <td>
                  {{ item.nama_instruktur }}
                  <div v-if="item.status_jadwal === 2" class="text-caption text-grey">
                    menggantikan {{ item.nama_instruktur_jadwal }}
                  </div>
                </td>
                <td>
                  <span
                    v-if="item.label_status"
                    :class="[
                      'status-badge',
                      item.status_jadwal === 1 ? 'status-libur' : 'status-diganti',
                    ]"
                    :title="item.keterangan ?? ''"
                  >
                    {{ item.label_status }}
                  </span>
                  <span v-else class="status-badge status-active">Aktif</span>
                </td>
                <td>
                  <div class="action-btns">
                    <v-btn
                      aria-label="Ubah"
                      :to="{ name: 'mo.jadwalHarian.edit', params: { id: item.id_jadwal_harian } }"
                      icon
                      variant="text"
                      color="soft"
                      size="small"
                    >
                      <v-icon size="18">mdi-pencil</v-icon>
                    </v-btn>
                  </div>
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
import type { JadwalHarian } from '@/api/types'
import { jam, hariTanggal } from '@/lib/format'
import { ref, computed, onMounted } from 'vue'
import { useToast } from 'vue-toastification'
import { jadwalHarian } from '@/api'

const toast = useToast()
const jadwal = ref<JadwalHarian[]>([])
const search = ref('')
const loading = ref(true)
const generating = ref(false)

// Every session gets its own row, so two sessions of a class on one day both show
function rows(data: JadwalHarian[], searchVal: string) {
  return data.filter((i) => i.nama_kelas?.toLowerCase().includes(searchVal.toLowerCase()))
}
const morningRows = computed(() =>
  rows(
    jadwal.value.filter((i) => i.jam !== null && i.jam < '12:00'),
    search.value,
  ),
)
const eveningRows = computed(() =>
  rows(
    jadwal.value.filter((i) => i.jam !== null && i.jam >= '12:00'),
    search.value,
  ),
)
const formatDay = hariTanggal

async function load() {
  jadwal.value = await jadwalHarian.list()
}

onMounted(async () => {
  try {
    await load()
  } catch {
    toast.error('Gagal memuat data.', { timeout: 2000 })
  } finally {
    loading.value = false
  }
})

async function generate() {
  generating.value = true
  try {
    // The API skips sessions that already exist, so generating twice is safe
    const res = await jadwalHarian.generate()
    await load()
    toast.success(res.message || 'Jadwal harian dibuat.', { timeout: 2000 })
  } catch {
    toast.error('Gagal generate jadwal.', { timeout: 2000 })
  } finally {
    generating.value = false
  }
}
</script>
