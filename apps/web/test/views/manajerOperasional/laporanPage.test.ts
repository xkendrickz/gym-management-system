import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createMemoryHistory, createRouter } from 'vue-router'
import { VSelect } from 'vuetify/components'
import api from '@/lib/axios'
import { periodeAwal } from '@/composables/useLaporan'
import laporanGym from '@/views/manajerOperasional/Laporan/laporanAktivitasGymPage.vue'
import laporanPendapatan from '@/views/manajerOperasional/Laporan/laporanPendapatanPage.vue'

vi.mock('@/lib/axios')
vi.mock('vue-toastification', () => ({ useToast: () => ({ error: vi.fn(), success: vi.fn() }) }))

const months = [
  { month: 11, nama_bulan: 'November' },
  { month: 12, nama_bulan: 'Desember' },
]
const gym = (bulan: string, jumlah: number) => ({
  data: [{ tanggal: `14 ${bulan} 2026`, jumlah_member: jumlah }],
  meta: { bulan, tahun: 2026, tanggal: '26 Desember 2026', total: jumlah },
})

function answers(map: Record<string, object>) {
  vi.mocked(api.get).mockImplementation(async (url: string) => {
    if (!(url in map)) throw new Error(`unexpected GET ${url}`)
    return { data: { message: 'ok', ...map[url] } }
  })
}

async function open(page: object, path: string) {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/laporan', component: page },
      { path: '/print/laporan/:jenis', name: 'print.laporan', component: { template: '<div/>' } },
    ],
  })
  await router.push(path)
  const wrapper = mount(page, { global: { plugins: [router] } })
  await flushPromises()
  return { wrapper, router }
}

describe('reports on screen', () => {
  beforeEach(() => vi.clearAllMocks())

  it('FR-RPT-05 starts at this month, or the latest period with data', () => {
    const now = new Date(2026, 11, 26)
    const years = [{ year: 2026 }]
    expect(periodeAwal({ months, years }, now)).toEqual({ bulan: 12, tahun: 2026 })
    // Sessions planned for January do not move the report ahead
    const januari = [{ month: 1, nama_bulan: 'Januari' }, ...months]
    expect(periodeAwal({ months: januari, years: [...years, { year: 2027 }] }, now)).toEqual({
      bulan: 12,
      tahun: 2026,
    })
    // A new year without data yet
    expect(periodeAwal({ months, years }, new Date(2027, 0, 2))).toEqual({ bulan: 12, tahun: 2026 })
    expect(periodeAwal({ months: [], years: [] }, now)).toEqual({ bulan: null, tahun: null })
  })

  it('FR-RPT-02 shows the chosen month, and prints only when asked', async () => {
    answers({
      '/dropdownAktivitasGym': { data: { months, years: [{ year: 2026 }] } },
      '/laporanAktivitasGym/12/2026': gym('Desember', 3),
      '/laporanAktivitasGym/11/2026': gym('November', 8),
    })
    const { wrapper, router } = await open(laporanGym, '/laporan?bulan=12&tahun=2026')
    expect(wrapper.find('tbody').text()).toContain('14 Desember 2026')

    wrapper.findAllComponents(VSelect)[0]!.vm.$emit('update:modelValue', 11)
    await flushPromises()
    expect(wrapper.find('tbody').text()).toContain('14 November 2026')
    expect(wrapper.find('.total-row').text()).toMatch(/TOTAL\s*8/)
    // Kept in the URL, so it is still there after printing
    expect(router.currentRoute.value.query).toEqual({ bulan: '11', tahun: '2026' })

    await wrapper.find('.cetak-btn').trigger('click')
    await flushPromises()
    expect(router.currentRoute.value.fullPath).toBe('/print/laporan/gym?bulan=11&tahun=2026')
  })

  it('FR-RPT-01 says so when there is nothing to report yet', async () => {
    answers({ '/dropdownPendapatan': { data: { years: [] } } })
    const { wrapper } = await open(laporanPendapatan, '/laporan')
    expect(wrapper.text()).toContain('Belum ada data untuk laporan ini.')
    expect(wrapper.find('.cetak-btn').attributes('disabled')).toBeDefined()
  })
})
