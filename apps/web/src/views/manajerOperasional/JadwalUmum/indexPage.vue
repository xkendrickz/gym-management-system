<template>
  <div class="page-header">
    <div>
      <h1 class="page-title">Jadwal umum</h1>
      <p class="page-subtitle">Jadwal kelas yang berulang setiap minggu.</p>
    </div>
    <v-btn
      :to="{ name: 'mo.jadwalUmum.create' }"
      rounded="lg"
      class="new-btn"
      prepend-icon="mdi-plus"
    >
      Tambah jadwal
    </v-btn>
  </div>

  <div v-if="loading" class="d-flex justify-center pa-8">
    <v-progress-circular indeterminate color="primary" />
  </div>

  <template v-else>
    <v-card v-for="section in sections" :key="section.label" class="table-card mb-4">
      <v-card-text class="pa-6">
        <h2 class="section-label">{{ section.label }}</h2>
        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>Hari</th>
                <th>Jam</th>
                <th>Kelas</th>
                <th>Instruktur</th>
                <th>Tarif</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="section.items.length === 0">
                <td colspan="6" class="empty-row">Tidak ada jadwal.</td>
              </tr>
              <!-- One row per weekly slot, so two slots of a class on one day both show -->
              <tr v-for="item in section.items" :key="item.id_jadwal_umum">
                <td>{{ namaHari(item.hari) }}</td>
                <td>{{ jam(item.jam) }}</td>
                <td>{{ item.nama_kelas }}</td>
                <td>{{ item.nama_instruktur }}</td>
                <td>{{ rupiah(item.tarif) }}</td>
                <td>
                  <div class="action-btns">
                    <v-btn
                      :to="{ name: 'mo.jadwalUmum.edit', params: { id: item.id_jadwal_umum } }"
                      icon
                      variant="text"
                      color="info"
                      size="small"
                      aria-label="Ubah"
                    >
                      <v-icon size="18">mdi-pencil</v-icon>
                    </v-btn>
                    <v-btn
                      icon
                      variant="text"
                      color="error"
                      size="small"
                      aria-label="Hapus"
                      @click="confirmDelete(item.id_jadwal_umum)"
                    >
                      <v-icon size="18">mdi-trash-can-outline</v-icon>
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

  <v-dialog v-model="deleteDialog" max-width="400">
    <v-card class="dialog-card">
      <v-card-text class="pa-6">
        <p class="dialog-title mb-2">Hapus Jadwal?</p>
        <p class="text-muted text-body-2">
          Kelas yang sudah lewat tetap tersimpan. Jika ada kelas mendatang yang sudah dibooking,
          liburkan dulu di Jadwal Harian.
        </p>
      </v-card-text>
      <v-card-actions class="px-6 pb-6 pt-0">
        <v-spacer />
        <v-btn variant="outlined" color="muted" rounded="lg" @click="deleteDialog = false"
          >Batal</v-btn
        >
        <v-btn
          color="error"
          variant="flat"
          rounded="lg"
          :loading="deleteLoading"
          @click="deleteJadwal"
          >Hapus</v-btn
        >
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>

<script setup lang="ts">
import type { JadwalUmum } from '@/api/types'
import { ref, computed, onMounted } from 'vue'
import { useToast } from 'vue-toastification'
import { jadwalUmum } from '@/api'
import { apiError } from '@/lib/apiError'
import { jam, rupiah } from '@/lib/format'
import { namaHari, urutanHari } from '@/lib/hari'

const toast = useToast()
const jadwal = ref<JadwalUmum[]>([])
const loading = ref(true)
const deleteDialog = ref(false)
const deleteLoading = ref(false)
const toDeleteId = ref<number | null>(null)

const sorted = computed(() =>
  [...jadwal.value].sort(
    (a, b) => urutanHari(a.hari) - urutanHari(b.hari) || String(a.jam).localeCompare(String(b.jam)),
  ),
)

const sections = computed(() => [
  { label: 'Kelas pagi, sebelum 12:00', items: sorted.value.filter((i) => i.jam < '12:00') },
  {
    label: 'Kelas siang dan sore, mulai 12:00',
    items: sorted.value.filter((i) => i.jam >= '12:00'),
  },
])

onMounted(async () => {
  try {
    jadwal.value = await jadwalUmum.all()
  } catch {
    toast.error('Gagal memuat data.', { timeout: 2000 })
  } finally {
    loading.value = false
  }
})

function confirmDelete(id: number) {
  toDeleteId.value = id
  deleteDialog.value = true
}

async function deleteJadwal() {
  if (!toDeleteId.value) return
  deleteLoading.value = true
  try {
    await jadwalUmum.remove(toDeleteId.value)
    jadwal.value = jadwal.value.filter((j) => j.id_jadwal_umum !== toDeleteId.value)
    toast.success('Jadwal dihapus.', { timeout: 2000 })
    deleteDialog.value = false
  } catch (e) {
    toast.error(apiError(e)?.message ?? 'Gagal menghapus jadwal.', { timeout: 4000 })
  } finally {
    deleteLoading.value = false
  }
}
</script>
