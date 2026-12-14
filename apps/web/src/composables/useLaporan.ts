import { reactive, ref, onMounted } from 'vue'
import { useToast } from 'vue-toastification'
import api from '@/lib/axios'
import type { Data } from '@/api/types'
import type { ReportType } from '@/lib/print'
import { usePrint } from './usePrint'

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
 * A report page: loads the months and years that have data, then opens the
 * chosen report on its print page.
 */
export function useLaporan(dropdownEndpoint: DropdownOp, jenis: ReportType, requiresBulan = true) {
  const toast = useToast()
  const { printLaporan } = usePrint()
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
      await printLaporan(jenis, {
        bulan: requiresBulan ? String(form.bulan) : undefined,
        tahun: String(form.tahun),
      })
    } finally {
      loading.value = false
    }
  }

  return { form, dropdown, loading, cetak }
}
