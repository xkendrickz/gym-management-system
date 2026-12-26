import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest'
import { mount, flushPromises, type VueWrapper } from '@vue/test-utils'
import { createMemoryHistory, createRouter } from 'vue-router'
import presensiPage from '@/views/manajerOperasional/PresensiInstruktur/indexPage.vue'
import api from '@/lib/axios'

vi.mock('@/lib/axios')
vi.mock('vue-toastification', () => ({
  useToast: () => ({ error: vi.fn(), success: vi.fn() }),
}))

const yoga = {
  id_instruktur: 1,
  nama_instruktur: 'Sari',
  id_kelas: 1,
  nama_kelas: 'Yoga',
  id_jadwal_harian: 31,
  hari: '2026-12-26',
  jam: '08:00:00',
  mulai_kelas: null as string | null,
  selesai_kelas: null as string | null,
  terlambat_menit: null as number | null,
  dicatat_oleh: null as string | null,
  dicatat_pada: null as string | null,
  mulai_dari: '07:30',
  mulai_sampai: '09:00',
  bisa_diisi: true,
  jumlah_peserta: 3,
  jumlah_hadir: 0,
}

async function open(row: Partial<typeof yoga>, now: string, path = '/') {
  vi.useFakeTimers({ toFake: ['Date'], now: new Date(`2026-12-26T${now}:00`) })
  vi.mocked(api.get).mockResolvedValue({ data: { message: 'ok', data: [{ ...yoga, ...row }] } })
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [{ path: '/', component: presensiPage }],
  })
  await router.push(path)
  const wrapper = mount(presensiPage, {
    global: { plugins: [router], stubs: { 'v-dialog': { template: '<div><slot /></div>' } } },
  })
  await flushPromises()
  return wrapper
}

const button = (w: VueWrapper, label: string) => w.findAll('button').find((b) => b.text() === label)

describe('Presensi instruktur page', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    for (const m of ['post', 'put'] as const)
      vi.mocked(api[m]).mockResolvedValue({ data: { message: 'ok', data: null } })
  })
  afterEach(() => vi.useRealTimers())

  it('FR-ATT-04 starts and ends a class with one tap, no typing', async () => {
    const wrapper = await open({}, '08:02')
    expect(wrapper.find('input[type=time]').exists()).toBe(false)
    await button(wrapper, 'Mulai sekarang')!.trigger('click')
    await flushPromises()
    expect(api.post).toHaveBeenCalledWith('/presensiInstruktur/31/mulai', {})

    const running = await open({ mulai_kelas: '2026-12-26 08:02:00', terlambat_menit: 2 }, '08:50')
    expect(running.text()).toContain('Berlangsung')
    expect(running.text()).toContain('Terlambat 2 menit')
    await button(running, 'Selesai sekarang')!.trigger('click')
    await flushPromises()
    expect(api.post).toHaveBeenLastCalledWith('/presensiInstruktur/31/selesai', {})
  })

  it('FR-ATT-04 waits for the class, and asks for the times once it should be over', async () => {
    const early = await open({}, '07:00')
    expect(button(early, 'Mulai sekarang')!.attributes('disabled')).toBeDefined()
    expect(early.text()).toContain('Bisa dimulai pukul 07:30')

    const late = await open({}, '10:00')
    expect(button(late, 'Mulai sekarang')).toBeUndefined()
    expect(button(late, 'Simpan')!.attributes('disabled')).toBeDefined()
    await late.find('input[aria-label="Mulai Yoga"]').setValue('08:05')
    await late.find('input[aria-label="Selesai Yoga"]').setValue('09:00')
    await button(late, 'Simpan')!.trigger('click')
    await flushPromises()
    expect(api.post).toHaveBeenCalledWith('/presensiInstruktur', {
      id_jadwal_harian: 31,
      mulai_kelas: '08:05',
      selesai_kelas: '09:00',
    })
  })

  it('FR-ATT-07 fills in a missed class of the days before', async () => {
    const wrapper = await open({ hari: '2026-12-25' }, '10:00', '/?tgl=2026-12-25')
    expect(vi.mocked(api.get).mock.lastCall![1]!.params).toEqual({ tanggal: '2026-12-25' })
    expect(button(wrapper, 'Kemarin')!.attributes('aria-pressed')).toBe('true')
    expect(wrapper.find('input[type=time]').exists()).toBe(true)

    const done = await open(
      {
        hari: '2026-12-25',
        mulai_kelas: '2026-12-25 08:00:00',
        selesai_kelas: '2026-12-25 09:00:00',
        terlambat_menit: 0,
        dicatat_oleh: 'Bu Rina',
        dicatat_pada: '2026-12-26 09:30:00',
      },
      '10:00',
      '/?tgl=2026-12-25',
    )
    expect(done.text()).toMatch(/Dicatat Bu Rina, Sabtu/)
  })
})
