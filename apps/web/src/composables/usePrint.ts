import { useRouter } from 'vue-router'
import type { ReceiptType, ReportPeriod, ReportType } from '@/lib/print'

/**
 * Opens a print page in the app (see views/Print). It loads the record from
 * the API, shows it as a sheet and opens the print dialog; Kembali returns.
 */
export function usePrint() {
  const router = useRouter()

  /** With `replace`, Kembali skips the page that asked, e.g. a form that is done */
  function printStruk(type: ReceiptType, id: number | string, replace = false) {
    return router.push({ name: 'print.struk', params: { type, id: String(id) }, replace })
  }

  function printLaporan(jenis: ReportType, { bulan, tahun }: ReportPeriod) {
    return router.push({
      name: 'print.laporan',
      params: { jenis },
      query: bulan ? { bulan, tahun } : { tahun },
    })
  }

  return { printStruk, printLaporan }
}
