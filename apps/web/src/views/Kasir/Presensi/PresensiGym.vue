<template>
  <div class="page-header">
    <h2 class="page-title">Presensi Gym</h2>
    <p class="page-subtitle">
      Booking gym hari ini. Presensi hanya bisa dicatat pada tanggal booking.
    </p>
  </div>

  <v-card class="table-card" rounded="xl">
    <v-card-text class="pa-6">
      <div v-if="loading" class="d-flex justify-center pa-8">
        <v-progress-circular indeterminate color="primary" />
      </div>
      <div v-else class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>Nama Member</th>
              <th>Tanggal</th>
              <th>Slot Waktu</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="bookings.length === 0">
              <td colspan="5" class="empty-row">Tidak ada booking gym hari ini.</td>
            </tr>
            <tr v-for="item in bookings" :key="item.id_booking_gym">
              <td>{{ item.nama_member }}</td>
              <td>{{ tanggal(item.tanggal) }}</td>
              <td>{{ jam(item.slot_waktu) }}</td>
              <td>
                <span
                  :class="['status-badge', item.status == 1 ? 'status-active' : 'status-inactive']"
                >
                  {{ item.status == 1 ? 'Hadir' : 'Belum' }}
                </span>
              </td>
              <td>
                <v-btn
                  v-if="item.status != 1"
                  size="small"
                  rounded="lg"
                  class="presensi-btn"
                  :loading="processingId === item.id_booking_gym"
                  @click="presensi(item.id_booking_gym)"
                >
                  Presensi
                </v-btn>
                <v-btn
                  v-else
                  size="small"
                  rounded="lg"
                  variant="outlined"
                  color="primary"
                  prepend-icon="mdi-printer"
                  :loading="processingId === item.id_booking_gym"
                  @click="item.id_presensi_gym && cetak(item.id_booking_gym, item.id_presensi_gym)"
                >
                  Cetak Struk
                </v-btn>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </v-card-text>
  </v-card>
</template>

<script setup lang="ts">
import { presensiGym } from '@/api'
import { useAction, useResource } from '@/composables/useResource'
import { usePrint } from '@/composables/usePrint'
import { jam, tanggal } from '@/lib/format'
import type { PresensiGym as PresensiGymRow } from '@/api/types'

const { data: bookings, loading } = useResource(
  async () => (await presensiGym.list({ per_page: 100 })).items,
  [] as PresensiGymRow[],
)
const { busy: processingId, act } = useAction()
const { printStruk } = usePrint()

// FR-ATT-01: check in, then print the receipt
function presensi(idBooking: number) {
  act(
    idBooking,
    async () => {
      const { message, data } = await presensiGym.mark(idBooking)
      await printStruk('gym', data.id_presensi_gym)
      return message
    },
    'Gagal mencatat presensi.',
  )
}

function cetak(idBooking: number, idPresensi: number) {
  act(
    idBooking,
    async () => {
      await printStruk('gym', idPresensi)
    },
    'Gagal mencetak struk.',
  )
}
</script>
