<template>
  <div class="page-header">
    <h2 class="page-title">Laporan Pendapatan</h2>
    <p class="page-subtitle">Laporan pendapatan tahunan</p>
  </div>

  <v-card class="form-card" rounded="xl">
    <v-card-text class="pa-6">
      <form @submit.prevent="cetak">
        <div class="form-grid">
          <div>
            <p class="field-label">Tahun</p>
            <v-select
              v-model="form.tahun"
              :items="dropdown.years"
              item-title="year"
              item-value="year"
              placeholder="Pilih tahun"
              variant="outlined"
              density="comfortable"
            />
          </div>
        </div>
        <v-divider class="my-6" />
        <div class="form-actions">
          <v-btn
            type="submit"
            :loading="loading"
            rounded="lg"
            class="cetak-btn"
            prepend-icon="mdi-printer"
          >
            Cetak Laporan
          </v-btn>
        </div>
      </form>
    </v-card-text>
  </v-card>
</template>

<script setup lang="ts">
import { useLaporan } from '@/composables/useLaporan'
import { rupiah } from '@/lib/format'

const { form, dropdown, loading, cetak } = useLaporan<'laporanPendapatan'>(
  'dropdownPendapatan',
  (f) => `/laporanPendapatan/${f.tahun}`,
  ({ data, meta: { total_tahunan, tahun, tanggal } }, { printLaporan }) => {
    printLaporan(
      `LAPORAN PENDAPATAN — ${tahun}`,
      `Tanggal cetak: ${tanggal}`,
      ['Bulan', 'Aktivasi', 'Deposit', 'Total'],
      data.map((i) => [
        i.nama_bulan,
        rupiah(i.total_aktivasi),
        rupiah(i.total_deposit),
        rupiah(i.total_bulanan),
      ]),
      ['TOTAL', rupiah(total_tahunan)],
    )
  },
  false, // ← no bulan needed
)
</script>
