import { useRouter } from 'vue-router'
import type { ReceiptType, ReportPeriod, ReportType } from '@/lib/print'

/**
 * Opens a print page in the app (see views/Print). It loads the record from
 * the API, shows it as a sheet and opens the print dialog; Kembali returns.
 */
export function usePrint() {
  const router = useRouter()

  function printStruk(type: ReceiptType, id: number | string) {
    return router.push({ name: 'print.struk', params: { type, id: String(id) } })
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
