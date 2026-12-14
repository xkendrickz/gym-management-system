<template>
  <div class="page-header">
    <div>
      <h2 class="page-title">Member</h2>
      <p class="page-subtitle">Manage all registered gym members</p>
    </div>
    <v-btn
      :to="{ name: 'kasir.member.create' }"
      rounded="lg"
      class="new-btn"
      prepend-icon="mdi-plus"
    >
      New Member
    </v-btn>
  </div>

  <v-card class="table-card" rounded="xl">
    <v-card-text class="pa-6">
      <!-- Search -->
      <v-text-field
        v-model="search"
        prepend-inner-icon="mdi-magnify"
        placeholder="Cari nama member..."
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
              <th>Member ID</th>
              <th>Nama</th>
              <th>Status</th>
              <th>Telepon</th>
              <th>Email</th>
              <th>Tanggal Lahir</th>
              <th>Tanggal Daftar</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="filtered.length === 0">
              <td colspan="8" class="empty-row">Tidak ada data member.</td>
            </tr>
            <tr v-for="item in filtered" :key="item.id_member">
              <td>
                <span class="member-id">{{ item.member_id }}</span>
              </td>
              <td class="font-weight-medium">{{ item.nama_member }}</td>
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
              <td>{{ item.email ?? '—' }}</td>
              <td>{{ tanggal(item.tanggal_lahir) }}</td>
              <td>{{ tanggal(item.tanggal_daftar) }}</td>
              <td>
                <div class="action-btns">
                  <v-btn
                    :to="{ name: 'kasir.member.edit', params: { id: item.id_member } }"
                    icon
                    variant="text"
                    color="blue"
                    size="small"
                  >
                    <v-icon size="18">mdi-pencil</v-icon>
                  </v-btn>
                  <v-btn icon variant="text" color="red" size="small" @click="confirmDelete(item)">
                    <v-icon size="18">mdi-trash-can-outline</v-icon>
                  </v-btn>
                  <v-btn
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
    <v-card rounded="xl" class="dialog-card">
      <v-card-text class="pa-6">
        <div class="d-flex align-center gap-3 mb-4">
          <div class="delete-icon-wrap">
            <v-icon color="red" size="24">mdi-alert-circle</v-icon>
          </div>
          <div>
            <p class="dialog-title">Hapus Member</p>
            <p class="dialog-subtitle">Tindakan ini tidak dapat dibatalkan.</p>
          </div>
        </div>
        <p class="text-sm text-muted">
          Yakin ingin menghapus member
          <strong class="text-high-emphasis">{{ toDelete?.nama_member }}</strong
          >?
        </p>
      </v-card-text>
      <v-card-actions class="px-6 pb-6 pt-0 gap-3">
        <v-spacer />
        <v-btn variant="outlined" color="grey" rounded="lg" @click="deleteDialog = false"
          >Batal</v-btn
        >
        <v-btn
          color="red"
          variant="flat"
          rounded="lg"
          :loading="deleteLoading"
          @click="deleteItem('id_member')"
          >Hapus</v-btn
        >
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>

<script setup lang="ts">
import type { Member } from '@/api/types'
import { tanggal } from '@/lib/format'
import { memberCardHtml } from '@/lib/memberCard'
import { useToast } from 'vue-toastification'
import { useTable } from '@/composables/useTable'
import TablePager from '@/components/TablePager.vue'
import api from '@/lib/axios'

const toast = useToast()

const {
  search,
  page,
  lastPage,
  total,
  loading,
  filtered,
  deleteDialog,
  deleteLoading,
  toDelete,
  confirmDelete,
  deleteItem,
} = useTable<Member>('/member')

async function printCard(id: number) {
  try {
    const res = await api.get(`/member/${id}`)
    const item = res.data.data
    const popup = window.open('', '_blank')
    if (!popup) return
    popup.document.write(memberCardHtml(item))
    popup.document.close()
    popup.focus()
    popup.print()
    popup.close()
  } catch {
    toast.error('Gagal mencetak member card.', { timeout: 2000 })
  }
}
</script>
