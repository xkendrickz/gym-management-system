<template>
  <div class="page-header">
    <div>
      <h1 class="page-title">{{ title }}</h1>
      <p class="page-subtitle">{{ subtitle }}</p>
    </div>
    <v-btn
      rounded="lg"
      class="cetak-btn"
      prepend-icon="mdi-printer"
      :disabled="!report"
      @click="cetak"
    >
      Cetak laporan
    </v-btn>
  </div>

  <v-card class="table-card">
    <v-card-text class="pa-6">
      <div v-if="dropdown.years.length" class="periode">
        <div v-if="bulanan">
          <label class="field-label" for="f-bulan">Bulan</label>
          <v-select
            id="f-bulan"
            v-model="form.bulan"
            :items="dropdown.months"
            item-title="nama_bulan"
            item-value="month"
            variant="outlined"
            density="comfortable"
            hide-details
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
            variant="outlined"
            density="comfortable"
            hide-details
          />
        </div>
      </div>

      <div v-if="loading" class="d-flex justify-center pa-8">
        <v-progress-circular indeterminate color="primary" />
      </div>
      <p v-else-if="error" class="home-empty">{{ error }}</p>
      <p v-else-if="!report" class="home-empty">Belum ada data untuk laporan ini.</p>
      <div v-else class="table-wrapper">
        <table class="data-table stack-table">
          <thead>
            <tr>
              <th v-for="h in report.headers" :key="h" scope="col">{{ h }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!report.rows.length">
              <td :colspan="report.headers.length" class="empty-row">
                Tidak ada data pada periode ini.
              </td>
            </tr>
            <tr v-for="(row, i) in report.rows" :key="i">
              <td v-for="(cell, j) in row" :key="j" :data-label="report.headers[j]">{{ cell }}</td>
            </tr>
            <tr v-if="report.totals && report.rows.length" class="total-row">
              <td :colspan="report.headers.length - report.totals.length + 1">
                {{ report.totals[0] }}
              </td>
              <td v-for="(t, i) in report.totals.slice(1)" :key="i" :data-label="report.totals[0]">
                {{ t }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </v-card-text>
  </v-card>
</template>

<script setup lang="ts">
import { useLaporan, type DropdownOp } from '@/composables/useLaporan'
import type { ReportType } from '@/lib/print'

// A report on screen for the period chosen; printing is a separate step
const props = defineProps<{
  title: string
  subtitle: string
  jenis: ReportType
  /** The endpoint with the periods that have data */
  periode: DropdownOp
  /** A report per month; otherwise per year */
  bulanan?: boolean
}>()

const { form, dropdown, loading, error, report, cetak } = useLaporan(
  props.periode,
  props.jenis,
  props.bulanan,
)
</script>

<style scoped>
.periode {
  display: flex;
  flex-wrap: wrap;
  gap: 16px;
  margin-bottom: 24px;
}

.periode > div {
  flex: 0 1 200px;
}

.total-row td {
  font-weight: 700;
}

/* As a card, the value carries the label */
@media (max-width: 768px) {
  .stack-table.data-table .total-row td:first-child {
    display: none;
  }
}
</style>
