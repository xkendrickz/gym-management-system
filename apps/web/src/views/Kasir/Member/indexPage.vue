<template>
  <div class="page-header">
    <div>
      <h1 class="page-title">Member</h1>
      <p class="page-subtitle">
        Semua member yang terdaftar. Buka namanya untuk aktivasi atau deposit.
      </p>
    </div>
    <v-btn
      :to="{ name: 'kasir.member.create' }"
      rounded="lg"
      class="new-btn"
      prepend-icon="mdi-plus"
    >
      Tambah member
    </v-btn>
  </div>

  <v-card class="table-card">
    <v-card-text class="pa-6">
      <!-- Search -->
      <v-text-field
        v-model="search"
        aria-label="Cari"
        prepend-inner-icon="mdi-magnify"
        placeholder="Cari nama member…"
        variant="outlined"
        density="comfortable"
        class="mb-4"
        style="max-width: 400px"
        hide-details
      />

      <!-- Loading -->
      <div v-if="loading" class="d-flex justify-center pa-8">
        <v-progress-circular indeterminate color="primary" />
      </div>

      <!-- Table -->
      <div v-else class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>ID member</th>
              <th>Nama</th>
              <th>Status</th>
              <th>Telepon</th>
              <th>Masa aktif</th>
              <th>Deposit reguler</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="items.length === 0">
              <td colspan="7" class="empty-row">Tidak ada data member.</td>
            </tr>
            <tr v-for="item in items" :key="item.id_member">
              <td>
                <span class="member-id">{{ item.member_id }}</span>
              </td>
              <td class="font-weight-medium">
                <router-link
                  :to="{ name: 'kasir.member.detail', params: { id: item.id_member } }"
                  class="name-link"
                >
                  {{ item.nama_member }}
                </router-link>
              </td>
              <td>
                <span
                  :class="[
                    'status-badge',
                    Number(item.status) === 1 ? 'status-active' : 'status-inactive',
                  ]"
                >
                  {{ Number(item.status) === 1 ? 'Aktif' : 'Tidak Aktif' }}
                </span>
              </td>
              <td>{{ item.telepon ?? '—' }}</td>
              <td>{{ tanggal(item.masa_aktif) }}</td>
              <td>{{ rupiah(item.sisa_deposit_reguler) }}</td>
              <td>
                <div class="action-btns">
                  <v-btn
                    aria-label="Ubah"
                    :to="{ name: 'kasir.member.edit', params: { id: item.id_member } }"
                    icon
                    variant="text"
                    color="soft"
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
                  <v-btn
                    aria-label="Cetak kartu member"
                    icon
                    variant="text"
                    color="primary"
                    size="small"
                    @click="printCard(item.id_member)"
                  >
                    <v-icon size="18">mdi-card-account-details</v-icon>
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

  <!-- Delete confirm dialog -->
  <v-dialog v-model="deleteDialog" max-width="400">
    <v-card class="dialog-card">
      <v-card-text class="pa-6">
        <div class="d-flex align-center gap-3 mb-4">
          <div class="delete-icon-wrap">
            <v-icon color="error" size="24">mdi-alert-circle</v-icon>
          </div>
          <div>
            <p class="dialog-title">Hapus Member</p>
            <p class="dialog-subtitle">Tindakan ini tidak dapat dibatalkan.</p>
          </div>
        </div>
        <p class="text-sm text-muted">
          Yakin ingin menghapus member
          <strong class="text-high-emphasis">{{ toDelete?.nama_member }}</strong>?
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
import type { Member } from '@/api/types'
import { rupiah, tanggal } from '@/lib/format'
import { usePrint } from '@/composables/usePrint'
import { member } from '@/api'
import { useDelete, useList } from '@/composables/useList'
import TablePager from '@/components/TablePager.vue'

const { printStruk } = usePrint()

const { items, search, page, lastPage, total, loading, load } = useList((q) => member.list(q))
const {
  dialog: deleteDialog,
  busy: deleteLoading,
  target: toDelete,
  ask: confirmDelete,
  confirm: deleteItem,
} = useDelete((row: Member) => member.remove(row.id_member), load)

// FR-MEM-03: the member card prints from its own page
function printCard(id: number) {
  printStruk('kartu', id)
}
</script>
