<template>
    <div class="page-header">
        <div>
            <h2 class="page-title">Akun Pegawai</h2>
            <p class="page-subtitle">Kelola akun admin dan kasir</p>
        </div>
        <v-btn :to="{ name: 'admin.pegawai.create' }" rounded="lg" class="new-btn" prepend-icon="mdi-plus">
            Tambah Akun
        </v-btn>
    </div>

    <v-card class="table-card" rounded="xl">
        <v-card-text class="pa-6">
            <v-text-field v-model="search" prepend-inner-icon="mdi-magnify" placeholder="Cari nama pegawai..."
                variant="outlined" density="comfortable" color="orange" bg-color="#1a1a1a" class="mb-4"
                style="max-width: 400px;" hide-details />

            <div v-if="loading" class="d-flex justify-center pa-8">
                <v-progress-circular indeterminate color="orange" />
            </div>

            <div v-else class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nama Pegawai</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Tanggal Lahir</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="filtered.length === 0">
                            <td colspan="5" class="empty-row">Tidak ada data pegawai.</td>
                        </tr>
                        <tr v-for="item in filtered" :key="item.id_pegawai">
                            <td class="font-weight-medium">{{ item.nama_pegawai }}</td>
                            <td>{{ item.username }}</td>
                            <td>
                                <v-chip :color="({ 1: 'orange', 2: 'green', 3: 'blue' } as Record<number, string>)[item.id_role]" size="small" variant="tonal">
                                    {{ ({ 1: 'Admin', 2: 'Manajer Operasional', 3: 'Kasir' } as Record<number, string>)[item.id_role] }}
                                </v-chip>
                            </td>
                            <td>{{ tanggal(item.tanggal_lahir) }}</td>
                            <td>
                                <div class="action-btns">
                                    <v-btn :to="{ name: 'admin.pegawai.edit', params: { id: item.id_pegawai } }" icon
                                        variant="text" color="blue" size="small">
                                        <v-icon size="18">mdi-pencil</v-icon>
                                    </v-btn>
                                    <v-btn icon variant="text" color="red" size="small" @click="confirmDelete(item)">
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

    <v-dialog v-model="deleteDialog" max-width="400">
        <v-card rounded="xl" style="background: #111111; border: 1px solid rgba(255,255,255,0.06);">
            <v-card-text class="pa-6">
                <div class="d-flex align-center gap-3 mb-4">
                    <div class="delete-icon-wrap"><v-icon color="red" size="24">mdi-alert-circle</v-icon></div>
                    <div>
                        <p class="dialog-title">Hapus Akun</p>
                        <p class="dialog-subtitle">Tindakan ini tidak dapat dibatalkan.</p>
                    </div>
                </div>
                <p class="text-sm" style="color: #9ca3af;">
                    Yakin ingin menghapus akun
                    <strong style="color: #f1f5f9;">{{ toDelete?.nama_pegawai }}</strong>?
                </p>
            </v-card-text>
            <v-card-actions class="px-6 pb-6 pt-0 gap-3">
                <v-spacer />
                <v-btn variant="outlined" color="grey" rounded="lg" @click="deleteDialog = false">Batal</v-btn>
                <v-btn color="red" variant="flat" rounded="lg" :loading="deleteLoading"
                    @click="deleteItem('id_pegawai')">Hapus</v-btn>
            </v-card-actions>
        </v-card>
    </v-dialog>
</template>

<script setup lang="ts">
import type { Pegawai } from '@/api/types'
import { tanggal } from '@/lib/format'
import { useTable } from '@/composables/useTable'
import TablePager from '@/components/TablePager.vue'

const { search, page, lastPage, total, loading, filtered, deleteDialog, deleteLoading, toDelete, confirmDelete, deleteItem } =
    useTable<Pegawai>('/pegawai')
</script>