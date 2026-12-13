import { reactive, ref, onMounted } from 'vue'
import { useToast } from 'vue-toastification'
import api from '@/lib/axios'
import type { Data, Meta } from '@/api/types'
import { useStruk } from './useStruk'

type ReportOp =
  | 'laporanAktivitasGym'
  | 'laporanAktivitasKelas'
  | 'laporanKinerjaInstruktur'
  | 'laporanPendapatan'

type DropdownOp = 'dropdownAktivitasGym' | 'dropdownAktivitasKelas' | 'dropdownPendapatan'

export interface LaporanForm {
  bulan: number | ''
  tahun: number | ''
}

export interface Periods {
  months: Data<'dropdownAktivitasGym'>['months']
  years: Data<'dropdownPendapatan'>['years']
}

/**
 * A report page: loads the months and years that have data, then fetches
 * the report and opens it for printing. `Op` names the report, so the
 * callback gets that report's rows and meta.
 */
export function useLaporan<Op extends ReportOp>(
  dropdownEndpoint: DropdownOp,
  reportEndpoint: (form: LaporanForm) => string,
  buildPrint: (
    report: { data: Data<Op>; meta: Meta<Op> },
    struk: ReturnType<typeof useStruk>,
  ) => void,
  requiresBulan = true,
) {
  const toast = useToast()
  const struk = useStruk()
  const loading = ref(false)
  const dropdown = ref<Periods>({ months: [], years: [] })
  const form = reactive<LaporanForm>({ bulan: '', tahun: '' })

  onMounted(async () => {
    try {
      const res = await api.get<{ data: Partial<Periods> }>(`/${dropdownEndpoint}`)
      // The revenue dropdown has years only (QA-03).
      dropdown.value = { months: res.data.data.months ?? [], years: res.data.data.years ?? [] }
    } catch {
      toast.error('Gagal memuat data.', { timeout: 2000 })
    }
  })

  async function cetak() {
    if (requiresBulan && (!form.bulan || !form.tahun)) {
      toast.error('Pilih bulan dan tahun.', { timeout: 2000 })
      return
    }
    if (!requiresBulan && !form.tahun) {
      toast.error('Pilih tahun terlebih dahulu.', { timeout: 2000 })
      return
    }
    loading.value = true
    try {
      const res = await api.get<{ data: Data<Op>; meta: Meta<Op> }>(reportEndpoint(form))
      buildPrint(res.data, struk)
    } catch {
      toast.error('Gagal mengambil data laporan.', { timeout: 2000 })
    } finally {
      loading.value = false
    }
  }

  return { form, dropdown, loading, cetak }
}
