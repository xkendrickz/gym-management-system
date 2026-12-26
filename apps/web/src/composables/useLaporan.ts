import { onMounted, reactive, ref, shallowRef, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { laporan } from '@/api'
import type { Data } from '@/api/types'
import { apiError } from '@/lib/apiError'
import { REPORTS, type Report, type ReportPeriod, type ReportType } from '@/lib/print'
import { usePrint } from './usePrint'

export type DropdownOp = 'dropdownAktivitasGym' | 'dropdownAktivitasKelas' | 'dropdownPendapatan'

export interface LaporanForm {
  bulan: number | null
  tahun: number | null
}

export interface Periods {
  months: Data<'dropdownAktivitasGym'>['months']
  years: Data<'dropdownPendapatan'>['years']
}

/** This month when it has data, otherwise the latest period that may */
export function periodeAwal({ months, years }: Periods, now = new Date()): LaporanForm {
  const terakhir = (list: number[], batas: number) =>
    list.filter((n) => n <= batas).at(-1) ?? list.at(-1) ?? null
  const tahun = terakhir(
    years.map((y) => y.year),
    now.getFullYear(),
  )
  return {
    tahun,
    bulan: terakhir(
      months.map((m) => m.month),
      tahun === now.getFullYear() ? now.getMonth() + 1 : 12,
    ),
  }
}

/**
 * A report page: loads the months and years that have data (FR-RPT-05), shows
 * the report of the period chosen, and opens it on its print page. The period
 * is kept in the URL (?bulan=&tahun=), so it is still there after printing.
 */
export function useLaporan(dropdownEndpoint: DropdownOp, jenis: ReportType, bulanan = true) {
  const route = useRoute()
  const router = useRouter()
  const { printLaporan } = usePrint()
  const loading = ref(true)
  const error = ref('')
  const report = shallowRef<Report | null>(null)
  const dropdown = ref<Periods>({ months: [], years: [] })
  const form = reactive<LaporanForm>({ bulan: null, tahun: null })

  const periode = (): ReportPeriod | null =>
    form.tahun && (form.bulan || !bulanan)
      ? { tahun: String(form.tahun), ...(bulanan && { bulan: String(form.bulan) }) }
      : null

  onMounted(async () => {
    try {
      const p = await laporan.periode(dropdownEndpoint)
      // The revenue dropdown has years only (QA-03).
      dropdown.value = { months: p.months ?? [], years: p.years ?? [] }
      const awal = periodeAwal(dropdown.value)
      form.bulan = Number(route.query.bulan) || awal.bulan
      form.tahun = Number(route.query.tahun) || awal.tahun
      if (!periode()) loading.value = false
    } catch (e) {
      error.value = apiError(e)?.message ?? 'Gagal memuat data.'
      loading.value = false
    }
  })

  // A quick second choice must not be overwritten by the first answer
  let permintaan = 0
  watch(form, async () => {
    const p = periode()
    if (!p) return
    const ini = ++permintaan
    loading.value = true
    error.value = ''
    router.replace({ query: { ...p } })
    try {
      const hasil = await REPORTS[jenis](p)
      if (ini === permintaan) report.value = hasil
    } catch (e) {
      if (ini !== permintaan) return
      report.value = null
      error.value = apiError(e)?.message ?? 'Gagal mengambil data laporan.'
    } finally {
      if (ini === permintaan) loading.value = false
    }
  })

  function cetak() {
    const p = periode()
    if (p) return printLaporan(jenis, p)
  }

  return { form, dropdown, loading, error, report, cetak }
}
