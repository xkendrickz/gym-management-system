<template>
  <div class="page-header">
    <h2 class="page-title">Laporan kinerja Instruktur</h2>
    <p class="page-subtitle">Aktivitas penggunaan gym bulanan</p>
  </div>

  <v-card class="form-card" rounded="xl">
    <v-card-text class="pa-6">
      <form @submit.prevent="cetak">
        <div class="form-grid">
          <div>
            <p class="field-label">Bulan</p>
            <v-select
              v-model="form.bulan"
              :items="dropdown.months"
              item-title="nama_bulan"
              item-value="month"
              placeholder="Pilih bulan"
              variant="outlined"
              density="comfortable"
            />
          </div>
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

const { form, dropdown, loading, cetak } = useLaporan<'laporanKinerjaInstruktur'>(
  'dropdownAktivitasKelas',
  (f) => `/laporanKinerjaInstruktur/${f.bulan}/${f.tahun}`,
  ({ data, meta: { bulan, tahun, tanggal } }, { printLaporan }) => {
    printLaporan(
      `LAPORAN KINERJA INSTRUKTUR — ${bulan} ${tahun}`,
      `Tanggal cetak: ${tanggal}`,
      ['Nama', 'Jumlah Hadir', 'Jumlah Libur', 'Waktu Terlambat (menit)'],
      data.map((i) => [
        i.nama_instruktur,
        String(i.jumlah_hadir),
        String(i.jumlah_libur),
        String(i.waktu_terlambat),
      ]),
    )
  },
)
</script>
