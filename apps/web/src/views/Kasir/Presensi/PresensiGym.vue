<template>
  <div class="page-header">
    <h1 class="page-title">Presensi gym</h1>
    <p class="page-subtitle">
      Booking gym {{ hariTanggal(hariIni()) }}. Presensi hanya bisa dicatat pada tanggal booking.
    </p>
  </div>

  <v-card class="table-card">
    <v-card-text class="pa-6">
      <div v-if="loading" class="d-flex justify-center pa-8">
        <v-progress-circular indeterminate color="primary" />
      </div>
      <div v-else class="table-wrapper">
        <table class="data-table stack-table">
          <thead>
            <tr>
              <th>Nama member</th>
              <th>Slot waktu</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="bookings.length === 0">
              <td colspan="4" class="empty-row">Tidak ada booking gym hari ini.</td>
            </tr>
            <tr v-for="item in bookings" :key="item.id_booking_gym">
              <td data-label="Nama member">{{ item.nama_member }}</td>
              <td data-label="Slot waktu">{{ jam(item.slot_waktu) }}</td>
              <td data-label="Status">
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
                  Cetak struk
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
import { hariIni, hariTanggal, jam } from '@/lib/format'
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
