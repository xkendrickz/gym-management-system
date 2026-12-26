<template>
  <div class="page-header">
    <h1 class="page-title">Pembatalan transaksi</h1>
    <p class="page-subtitle">
      Kasir mengajukan, Anda yang memutuskan. Transaksi yang dibatalkan keluar dari laporan
      pendapatan.
    </p>
  </div>

  <div v-if="loading && !pembatalan.length" class="d-flex justify-center pa-8">
    <v-progress-circular indeterminate color="primary" />
  </div>

  <template v-else>
    <v-card class="table-card mb-4">
      <v-card-text class="pa-6">
        <h2 class="section-label">Menunggu keputusan</h2>
        <p v-if="menunggu.length === 0" class="home-empty">Tidak ada pengajuan baru.</p>
        <ul v-else class="row-list">
          <li v-for="p in menunggu" :key="p.id_pembatalan" class="pengajuan">
            <div class="pengajuan-info">
              <p class="font-weight-bold ma-0">
                {{ namaTransaksi(p) }} {{ rupiah(p.nominal) }} · {{ p.nama_member }}
              </p>
              <p class="row-meta ma-0">
                No. {{ p.no_struk }} · {{ hariTanggal(p.tanggal) }} · diajukan
                {{ p.diajukan_oleh }}
              </p>
              <p class="mt-2 mb-0">{{ p.alasan }}</p>
            </div>
            <div class="pengajuan-aksi">
              <v-btn class="konfirmasi-btn" :disabled="busy !== null" @click="buka(p)">
                Setujui
              </v-btn>
              <v-btn
                variant="text"
                color="error"
                :loading="busy === `tolak-${p.id_pembatalan}`"
                :disabled="busy !== null"
                @click="tolak(p)"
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
                <th>Transaksi</th>
                <th>Member</th>
                <th>Jumlah</th>
                <th>Alasan</th>
                <th>Kasir</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="diputuskan.length === 0">
                <td colspan="6" class="empty-row">Belum ada pembatalan yang diputuskan.</td>
              </tr>
              <tr v-for="p in diputuskan" :key="p.id_pembatalan">
                <td data-label="Transaksi">
                  <span>
                    {{ namaTransaksi(p) }}
                    <span class="row-meta d-block"
                      >{{ p.no_struk }} · {{ tanggal(p.tanggal) }}</span
                    ></span
                  >
                </td>
                <td data-label="Member">{{ p.nama_member }}</td>
                <td data-label="Jumlah">{{ rupiah(p.nominal) }}</td>
                <td data-label="Alasan" class="alasan">{{ p.alasan }}</td>
                <td data-label="Kasir">{{ p.diajukan_oleh }}</td>
                <td data-label="Status">
                  <span v-if="p.status === VOID.Approved" class="status-badge status-libur"
                    >Dibatalkan</span
                  >
                  <span v-else class="status-badge status-inactive">Ditolak</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </v-card-text>
    </v-card>
  </template>

  <!-- A decision is final, so show what it takes back first -->
  <ConfirmDialog
    v-if="target"
    v-model="dialog"
    :title="`Batalkan ${namaTransaksi(target).toLowerCase()} ${target.nama_member}?`"
    confirm-label="Ya, batalkan transaksi"
    danger
    :loading="busy === `setuju-${target.id_pembatalan}`"
    @confirm="setujui(target)"
  >
    <InfoRow label="No. struk" :value="target.no_struk" />
    <InfoRow label="Dibayar" :value="rupiah(target.nominal)" />
    <InfoRow label="Alasan kasir" :value="target.alasan" />
    <template v-if="target.jenis === 'depositReguler'">
      <InfoRow label="Ditarik dari saldo" :value="rupiah(ditarik(target))" />
      <InfoRow label="Saldo member sekarang" :value="rupiah(target.sisa_deposit_reguler)" />
      <v-alert
        v-if="target.sisa_deposit_reguler < ditarik(target)"
        type="warning"
        variant="tonal"
        density="compact"
        class="mt-4"
      >
        Saldo member tidak cukup untuk ditarik. Minta kasir mencatat deposit yang benar dulu, lalu
        setujui pembatalan ini.
      </v-alert>
    </template>
    <p v-else-if="target.jenis === 'aktivasi'" class="dialog-subtitle pt-4">
      Masa aktif member kembali seperti sebelum aktivasi ini. Booking setelah tanggal itu dibatalkan
      dan depositnya dikembalikan.
    </p>
    <p v-else class="dialog-subtitle pt-4">
      Paket ini tidak bisa dipakai lagi. Paket yang sudah dipakai booking tidak bisa dibatalkan.
    </p>
  </ConfirmDialog>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { pembatalan as pembatalanApi } from '@/api'
import type { Pembatalan } from '@/api/types'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import InfoRow from '@/components/InfoRow.vue'
import { useAction, useResource } from '@/composables/useResource'
import { hariTanggal, rupiah, tanggal } from '@/lib/format'
import { TRANSACTION_LABEL, VOID } from '@/lib/status'

// FR-DEP-05. Every pending request, and the latest 50 decided ones
const {
  data: pembatalan,
  loading,
  load,
} = useResource<Pembatalan[]>(async () => {
  const [pending, decided] = await Promise.all([
    pembatalanApi.list({ status: '0', per_page: 100 }),
    pembatalanApi.list({ status: '1,2', per_page: 50 }),
  ])
  return [...pending.items, ...decided.items]
}, [])
const menunggu = computed(() => pembatalan.value.filter((p) => p.status === VOID.Pending))
const diputuskan = computed(() => pembatalan.value.filter((p) => p.status !== VOID.Pending))

const namaTransaksi = (p: Pembatalan) =>
  `${TRANSACTION_LABEL[p.jenis]}${p.nama_kelas ? ` ${p.nama_kelas}` : ''}`
/** A top-up goes back with its bonus */
const ditarik = (p: Pembatalan) => p.nominal + p.bonus

const { busy, act } = useAction()
const dialog = ref(false)
const target = ref<Pembatalan | null>(null)

function buka(p: Pembatalan) {
  target.value = p
  dialog.value = true
}

async function setujui(p: Pembatalan) {
  const ok = await act(
    `setuju-${p.id_pembatalan}`,
    async () => (await pembatalanApi.putuskan(p.id_pembatalan, { status: VOID.Approved })).message,
    'Gagal membatalkan transaksi.',
  )
  dialog.value = false
  if (ok) await load()
}

async function tolak(p: Pembatalan) {
  const ok = await act(
    `tolak-${p.id_pembatalan}`,
    async () => (await pembatalanApi.putuskan(p.id_pembatalan, { status: VOID.Rejected })).message,
    'Gagal menolak pembatalan.',
  )
  if (ok) await load()
}
</script>

<style scoped>
.row-list li.pengajuan {
  align-items: flex-start;
  flex-wrap: wrap;
  padding-inline: 0;
}

.pengajuan-info {
  flex: 1 1 280px;
  min-width: 0;
  overflow-wrap: anywhere;
}

.pengajuan-aksi {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.alasan {
  overflow-wrap: anywhere;
}
</style>
