<template>
  <div class="page-header">
    <h2 class="page-title">Presensi Kelas</h2>
    <p class="page-subtitle">Kehadiran kelas yang dicatat instruktur. Cetak struk untuk member.</p>
  </div>

  <v-card class="table-card" rounded="xl">
    <v-card-text class="pa-6">
      <v-text-field
        v-model="search"
        prepend-inner-icon="mdi-magnify"
        placeholder="Cari no struk, member, kelas..."
        variant="outlined"
        density="comfortable"
        class="mb-4"
        style="max-width: 400px"
        hide-details
      />

      <div v-if="loading" class="d-flex justify-center pa-8">
        <v-progress-circular indeterminate color="primary" />
      </div>
      <div v-else class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>No Struk</th>
              <th>Tanggal Kelas</th>
              <th>Kelas</th>
              <th>Instruktur</th>
              <th>Member</th>
              <th>Jenis</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="bookings.length === 0">
              <td colspan="7" class="empty-row">Belum ada presensi kelas.</td>
            </tr>
            <tr v-for="item in bookings" :key="item.id_presensi_kelas">
              <td>{{ item.no_struk }}</td>
              <td>{{ tanggal(item.hari) }}</td>
              <td>{{ item.nama_kelas }}</td>
              <td>{{ item.nama_instruktur }}</td>
              <td>{{ item.nama_member }}</td>
              <td>
                <span
                  :class="['jenis-badge', isPaket(item.jenis) ? 'jenis-paket' : 'jenis-reguler']"
                >
                  {{ isPaket(item.jenis) ? 'Paket' : 'Reguler' }}
                </span>
              </td>
              <td>
                <v-btn
                  size="small"
                  rounded="lg"
                  variant="outlined"
                  color="primary"
                  prepend-icon="mdi-printer"
                  :loading="processingId === item.id_presensi_kelas"
                  @click="cetak(item.id_presensi_kelas)"
                >
                  Cetak Struk
                </v-btn>
              </td>
            </tr>
          </tbody>
        </table>
        <TablePager v-model="page" :length="lastPage" :total="total" />
      </div>
    </v-card-text>
  </v-card>
</template>

<script setup lang="ts">
import type { PresensiKelas } from '@/api/types'
import { ref } from 'vue'
import { useToast } from 'vue-toastification'
import { useTable } from '@/composables/useTable'
import { useStruk } from '@/composables/useStruk'
import TablePager from '@/components/TablePager.vue'
import { tanggal } from '@/lib/format'
import api from '@/lib/axios'
import { apiError } from '@/lib/apiError'

const toast = useToast()
const {
  items: bookings,
  search,
  page,
  lastPage,
  total,
  loading,
} = useTable<PresensiKelas>('/presensiKelas')
const { printStruk } = useStruk()
const processingId = ref<number | null>(null)

async function run(id: number, action: () => Promise<void>, failMessage: string) {
  processingId.value = id
  try {
    await action()
  } catch (e) {
    toast.error(apiError(e)?.message ?? failMessage, { timeout: 3000 })
  } finally {
    processingId.value = null
  }
}

const isPaket = (jenis: string | null) => String(jenis).toLowerCase() === 'paket'

// FR-ATT-03: the receipt prints the values stored when attendance was marked
function cetak(id: number) {
  run(
    id,
    async () => {
      const res = await api.get(`/presensiKelas/${id}/struk`)
      printStruk('kelas', res.data.data)
    },
    'Gagal mencetak struk.',
  )
}
</script>
