<template>
  <div class="page-header">
    <h1 class="page-title">Laporan kinerja instruktur</h1>
    <p class="page-subtitle">Kehadiran dan keterlambatan instruktur per bulan.</p>
  </div>

  <v-card class="form-card">
    <v-card-text class="pa-6">
      <form @submit.prevent="cetak">
        <div class="form-grid">
          <div>
            <label class="field-label" for="f-bulan">Bulan</label>
            <v-select
              id="f-bulan"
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
            <label class="field-label" for="f-tahun">Tahun</label>
            <v-select
              id="f-tahun"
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
            Cetak laporan
          </v-btn>
        </div>
      </form>
    </v-card-text>
  </v-card>
</template>

<script setup lang="ts">
import { useLaporan } from '@/composables/useLaporan'

const { form, dropdown, loading, cetak } = useLaporan('dropdownAktivitasKelas', 'kinerja')
</script>
