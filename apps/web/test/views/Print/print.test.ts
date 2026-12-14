import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createRouter, createMemoryHistory } from 'vue-router'
import api from '@/lib/axios'
import StrukPage from '@/views/Print/StrukPage.vue'
import LaporanPage from '@/views/Print/LaporanPage.vue'
import LaporanPendapatan from '@/views/manajerOperasional/Laporan/laporanPendapatanPage.vue'

vi.mock('@/lib/axios')
vi.mock('vue-toastification', () => ({ useToast: () => ({ error: vi.fn(), success: vi.fn() }) }))

const router = createRouter({
  history: createMemoryHistory(),
  routes: [
    { path: '/', component: { template: '<div/>' } },
    { path: '/print/struk/:type/:id', name: 'print.struk', component: StrukPage },
    { path: '/print/laporan/:jenis', name: 'print.laporan', component: LaporanPage },
  ],
})

/** api.get answers by URL, as {data: {message, data, meta}}. */
function answers(map: Record<string, { data: unknown; meta?: unknown }>) {
  vi.mocked(api.get).mockImplementation(async (url: string) => {
    if (!(url in map)) throw new Error(`unexpected GET ${url}`)
    return { data: { message: 'ok', ...map[url] } }
  })
}

async function open(path: string, page: typeof StrukPage | typeof LaporanPage) {
  await router.push(path)
  const wrapper = mount(page, { global: { plugins: [router] } })
  await flushPromises()
  return wrapper
}

beforeEach(() => {
  vi.clearAllMocks()
  window.print = vi.fn()
})

describe('receipt print page', () => {
  it('FR-MEM-03 prints the member card with id, name, address and phone', async () => {
    answers({
      '/member/5': {
        data: { member_id: '26.12.001', nama_member: 'Siti Rahma', alamat: null, telepon: '0812' },
      },
    })
    const wrapper = await open('/print/struk/kartu/5', StrukPage)

    expect(wrapper.text()).toContain('MEMBER CARD')
    expect(wrapper.text()).toContain('26.12.001')
    expect(wrapper.text()).toContain('Siti Rahma')
    expect(wrapper.text()).toContain('0812')
    expect(wrapper.text()).toContain('—') // no address
    expect(window.print).toHaveBeenCalledTimes(1)
  })

  it('QA-14 shows markup in names as text', async () => {
    answers({
      '/member/5': { data: { member_id: 'M1', nama_member: '<img src=x onerror=alert(1)>' } },
    })
    const wrapper = await open('/print/struk/kartu/5', StrukPage)

    expect(wrapper.find('img').exists()).toBe(false)
    expect(wrapper.text()).toContain('<img src=x onerror=alert(1)>')
  })

  it('FR-ATT-03 prints a class receipt from the stored values, by payment type', async () => {
    const struk = {
      no_struk: '26.12.010',
      tanggal: '2026-12-14',
      member_id: '26.12.001',
      nama_member: 'Budi',
      nama_kelas: 'Yoga',
      nama_instruktur: 'Sari',
      tarif: 150000,
      sisa_deposit_reguler: 850000,
      sisa_deposit_paket: null,
      berlaku_sampai: null,
    }
    answers({
      '/presensiKelas/1/struk': { data: { ...struk, jenis: 'reguler' } },
      '/presensiKelas/2/struk': {
        data: { ...struk, jenis: 'paket', sisa_deposit_paket: 4, berlaku_sampai: '2027-01-14' },
      },
    })

    const reguler = await open('/print/struk/kelas/1', StrukPage)
    expect(reguler.text()).toContain('STRUK PRESENSI KELAS')
    expect(reguler.text()).toContain('No: 26.12.010')
    expect(reguler.text()).toMatch(/Sisa Deposit\s*Rp\s?850\.000/)
    expect(reguler.text()).not.toContain('Sisa Deposit Paket')

    const paket = await open('/print/struk/kelas/2', StrukPage)
    expect(paket.text()).toContain('Sisa Deposit Paket')
    expect(paket.text()).toContain('4 sesi')
  })

  it('FR-DEP-01 prints the top-up receipt with balance before, bonus and new balance', async () => {
    answers({
      '/depositReguler/3': {
        data: {
          no_struk: '26.12.020',
          tanggal: '2026-12-14',
          member_id: '26.12.001',
          nama_member: 'Budi',
          deposit: 3000000,
          bonus: 300000,
          sisa_deposit_sebelum: 600000,
          total_deposit_reguler: 3900000,
          id_pegawai: 3,
          nama_pegawai: 'Kasir',
        },
      },
    })
    const wrapper = await open('/print/struk/depositReguler/3', StrukPage)

    expect(wrapper.text()).toContain('STRUK DEPOSIT REGULER')
    expect(wrapper.text()).toMatch(/Bonus Deposit\s*Rp\s?300\.000/)
    expect(wrapper.text()).toMatch(/Total Deposit\s*Rp\s?3\.900\.000/)
    expect(wrapper.text()).toContain('P3 / Kasir')
  })

  it('says so for an unknown receipt type, and does not print', async () => {
    const wrapper = await open('/print/struk/apa/1', StrukPage)
    expect(wrapper.text()).toContain('Jenis struk tidak dikenal.')
    expect(window.print).not.toHaveBeenCalled()
  })
})

describe('report print page', () => {
  it('FR-RPT-01 prints the yearly revenue with a total row', async () => {
    answers({
      '/laporanPendapatan/2026': {
        data: [
          {
            bulan: 12,
            nama_bulan: 'Desember',
            total_aktivasi: 3000000,
            total_deposit: 1000000,
            total_bulanan: 4000000,
          },
        ],
        meta: { tahun: 2026, tanggal: '14 Desember 2026', total_tahunan: 4000000 },
      },
    })
    const wrapper = await open('/print/laporan/pendapatan?tahun=2026', LaporanPage)

    expect(wrapper.text()).toContain('LAPORAN PENDAPATAN — 2026')
    expect(wrapper.findAll('tbody tr')).toHaveLength(2)
    expect(wrapper.find('.total-row').text()).toMatch(/TOTAL\s*Rp\s?4\.000\.000/)
    expect(window.print).toHaveBeenCalledTimes(1)
  })

  it('FR-RPT-02 prints a month of gym activity', async () => {
    answers({
      '/laporanAktivitasGym/12/2026': {
        data: [{ tanggal: '14 Desember 2026', jumlah_member: 3 }],
        meta: { bulan: 'Desember', tahun: 2026, tanggal: '14 Desember 2026', total: 3 },
      },
    })
    const wrapper = await open('/print/laporan/gym?bulan=12&tahun=2026', LaporanPage)

    expect(wrapper.text()).toContain('LAPORAN AKTIVITAS GYM — Desember 2026')
    expect(wrapper.find('tbody tr').text()).toContain('14 Desember 2026')
  })

  it('FR-RPT-05 the report form opens the print page for the chosen year', async () => {
    answers({ '/dropdownPendapatan': { data: { years: [2026] } } })
    await router.push('/')
    const push = vi.spyOn(router, 'push')
    const wrapper = mount(LaporanPendapatan, { global: { plugins: [router] } })
    await flushPromises()

    // No year yet: nothing opens
    await wrapper.find('form').trigger('submit')
    expect(push).not.toHaveBeenCalled()
    ;(wrapper.vm as unknown as { form: { tahun: number } }).form.tahun = 2026
    await wrapper.find('form').trigger('submit')
    expect(push).toHaveBeenCalledWith({
      name: 'print.laporan',
      params: { jenis: 'pendapatan' },
      query: { tahun: '2026' },
    })
  })
})
