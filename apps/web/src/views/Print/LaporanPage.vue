<template>
  <PrintSheet :title="report?.title ?? 'Laporan'" :ready="!!report" :error="error" :width="650">
    <template v-if="report">
      <h3 class="title">{{ report.title }}</h3>
      <p class="subtitle">{{ report.subtitle }}</p>
      <table>
        <thead>
          <tr>
            <th v-for="h in report.headers" :key="h">{{ h }}</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(row, i) in report.rows" :key="i">
            <td v-for="(cell, j) in row" :key="j">{{ cell }}</td>
          </tr>
          <tr v-if="!report.rows.length">
            <td :colspan="report.headers.length" class="empty">Tidak ada data.</td>
          </tr>
          <tr v-if="report.totals" class="total-row">
            <td :colspan="report.headers.length - report.totals.length + 1" class="right">
              {{ report.totals[0] }}
            </td>
            <td v-for="(t, i) in report.totals.slice(1)" :key="i">{{ t }}</td>
          </tr>
        </tbody>
      </table>
    </template>
  </PrintSheet>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import PrintSheet from '@/components/PrintSheet.vue'
import { isReportType, REPORTS, type Report } from '@/lib/print'
import { apiError } from '@/lib/apiError'

// /print/laporan/:jenis?bulan=&tahun= — the MO's monthly and yearly reports
const route = useRoute()
const report = ref<Report | null>(null)
const error = ref('')

onMounted(async () => {
  const jenis = String(route.params.jenis)
  if (!isReportType(jenis)) {
    error.value = 'Jenis laporan tidak dikenal.'
    return
  }
  try {
    report.value = await REPORTS[jenis]({
      bulan: route.query.bulan ? String(route.query.bulan) : undefined,
      tahun: String(route.query.tahun ?? ''),
    })
  } catch (e) {
    error.value = apiError(e)?.message ?? 'Gagal mengambil data laporan.'
  }
})
</script>

<style scoped>
.title {
  font-size: 14px;
  text-decoration: underline;
  margin: 16px 0 4px;
}

.subtitle {
  font-size: 12px;
  color: #6b7280;
  margin: 0 0 12px;
}

table {
  width: 100%;
  border-collapse: collapse;
}

th,
td {
  border: 1px solid #e5e7eb;
  padding: 8px 12px;
  font-size: 13px;
  text-align: left;
}

th {
  background: #f9fafb;
  font-weight: 600;
}

.right {
  text-align: right;
}

.empty {
  text-align: center;
  color: #6b7280;
}

.total-row td {
  font-weight: 700;
  background: #fdf6dc;
}
</style>
