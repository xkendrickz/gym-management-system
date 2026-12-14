<template>
  <div class="page-header">
    <div>
      <h1 class="page-title">Kelas</h1>
      <p class="page-subtitle">Kelas yang ada di jadwal beserta tarifnya.</p>
    </div>
    <v-btn
      :to="{ name: 'admin.kelas.create' }"
      rounded="lg"
      class="new-btn"
      prepend-icon="mdi-plus"
    >
      Tambah kelas
    </v-btn>
  </div>

  <v-card class="table-card">
    <v-card-text class="pa-6">
      <v-text-field
        v-model="search"
        aria-label="Cari"
        prepend-inner-icon="mdi-magnify"
        placeholder="Cari nama kelas…"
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
              <th>Nama kelas</th>
              <th>Tarif</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="items.length === 0">
              <td colspan="3" class="empty-row">Tidak ada data kelas.</td>
            </tr>
            <tr v-for="item in items" :key="item.id_kelas">
              <td class="font-weight-medium">{{ item.nama_kelas }}</td>
              <td>{{ formatRupiah(item.tarif) }}</td>
              <td>
                <div class="action-btns">
                  <v-btn
                    aria-label="Ubah"
                    :to="{ name: 'admin.kelas.edit', params: { id: item.id_kelas } }"
                    icon
                    variant="text"
                    color="info"
                    size="small"
                  >
                    <v-icon size="18">mdi-pencil</v-icon>
                  </v-btn>
                  <v-btn
                    aria-label="Hapus"
                    icon
                    variant="text"
                    color="error"
                    size="small"
                    @click="confirmDelete(item)"
                  >
                    <v-icon size="18">mdi-trash-can-outline</v-icon>
                  </v-btn>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
        <TablePager v-model="page" :length="lastPage" :total="total" />
      </div>
    </v-card-text>
  </v-card>

  <!-- Delete dialog -->
  <v-dialog v-model="deleteDialog" max-width="400">
    <v-card class="dialog-card">
      <v-card-text class="pa-6">
        <div class="d-flex align-center gap-3 mb-4">
          <div class="delete-icon-wrap">
            <v-icon color="error" size="24">mdi-alert-circle</v-icon>
          </div>
          <div>
            <p class="dialog-title">Hapus Kelas</p>
            <p class="dialog-subtitle">Tindakan ini tidak dapat dibatalkan.</p>
          </div>
        </div>
        <p class="text-sm text-muted">
          Yakin ingin menghapus
          <strong class="text-high-emphasis">{{ toDelete?.nama_kelas }}</strong
          >?
        </p>
      </v-card-text>
      <v-card-actions class="px-6 pb-6 pt-0 gap-3">
        <v-spacer />
        <v-btn variant="outlined" color="muted" rounded="lg" @click="deleteDialog = false"
          >Batal</v-btn
        >
        <v-btn
          color="error"
          variant="flat"
          rounded="lg"
          :loading="deleteLoading"
          @click="deleteItem()"
          >Hapus</v-btn
        >
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>

<script setup lang="ts">
import type { Kelas } from '@/api/types'
import { kelas } from '@/api'
import { useDelete, useList } from '@/composables/useList'
import TablePager from '@/components/TablePager.vue'

const { items, search, page, lastPage, total, loading, load } = useList((q) => kelas.list(q))
const {
  dialog: deleteDialog,
  busy: deleteLoading,
  target: toDelete,
  ask: confirmDelete,
  confirm: deleteItem,
} = useDelete((row: Kelas) => kelas.remove(row.id_kelas), load)

function formatRupiah(value: number) {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
  }).format(value)
}
</script>
