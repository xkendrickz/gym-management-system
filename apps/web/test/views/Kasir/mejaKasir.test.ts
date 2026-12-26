import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest'
import { mount, flushPromises, type VueWrapper } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { createMemoryHistory, createRouter } from 'vue-router'
import api from '@/lib/axios'
import { hariIni } from '@/lib/format'
import aktivasiPage from '@/views/Kasir/Transaksi/aktivasiPage.vue'
import createPage from '@/views/Kasir/Member/createPage.vue'
import daftarPage from '@/views/Kasir/Transaksi/daftarPage.vue'
import detailPage from '@/views/Kasir/Member/detailPage.vue'
import PresensiGym from '@/views/Kasir/Presensi/PresensiGym.vue'

vi.mock('@/lib/axios')
const toast = { error: vi.fn(), success: vi.fn() }
vi.mock('vue-toastification', () => ({ useToast: () => toast }))

const stub = { template: '<div/>' }
const newRouter = () =>
  createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/kasir/member', name: 'kasir.member.index', component: stub },
      { path: '/kasir/member/:id', name: 'kasir.member.detail', component: stub },
      { path: '/kasir/member/create', name: 'kasir.member.create', component: stub },
      { path: '/kasir/member/edit/:id', name: 'kasir.member.edit', component: stub },
      { path: '/kasir/aktivasi', name: 'kasir.aktivasi', component: stub },
      { path: '/kasir/depositReguler', name: 'kasir.depositreguler', component: stub },
      { path: '/kasir/depositKelas', name: 'kasir.depositkelas', component: stub },
      { path: '/kasir/transaksi', name: 'kasir.transaksi', component: stub },
      { path: '/print/struk/:type/:id', name: 'print.struk', component: stub },
    ],
  })

async function open(page: object, path: string) {
  const router = newRouter()
  await router.push(path)
  const wrapper = mount(page, {
    global: { plugins: [router], stubs: { 'v-dialog': { template: '<div><slot /></div>' } } },
  })
  await flushPromises()
  return { wrapper, router }
}

const text = (w: VueWrapper) => w.text().replace(/\s+/g, ' ')
const button = (w: VueWrapper, label: string) => w.findAll('button').find((b) => b.text() === label)

const budi = {
  id_member: 7,
  member_id: '26.12.7',
  nama_member: 'Budi',
  status: 1,
  masa_aktif: hariIni(30),
  sisa_deposit_reguler: 450000,
  paket: [
    {
      id_deposit_paket: 2,
      id_kelas: 1,
      nama_kelas: 'Yoga',
      jumlah_deposit_paket: 4,
      berlaku_sampai: '2027-01-15',
    },
  ],
}
const meta = { page: 1, per_page: 50, total: 1, last_page: 1 }

/** api.get answers by URL */
function answers(map: Record<string, object>) {
  vi.mocked(api.get).mockImplementation(async (url: string) => {
    if (!(url in map)) throw new Error(`unexpected GET ${url}`)
    return { data: { message: 'ok', ...map[url] } }
  })
}

describe('kasir desk', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    setActivePinia(createPinia())
  })
  afterEach(() => vi.useRealTimers())

  it('FR-DEP-03 shows what a member has left and links every sale to them', async () => {
    answers({ '/member/7': { data: budi } })
    const { wrapper } = await open(detailPage, '/kasir/member/7')
    expect(text(wrapper)).toContain('Rp 450.000')
    expect(text(wrapper)).toContain('Yoga · 4 sesi')
    const links = wrapper.findAll('a').map((a) => a.attributes('href'))
    expect(links).toEqual(
      expect.arrayContaining([
        '/kasir/aktivasi?member=7',
        '/kasir/depositReguler?member=7',
        '/kasir/depositKelas?member=7',
      ]),
    )
    expect(text(wrapper)).toContain('Perpanjang')
  })

  it('FR-MEM-04 opens a sale with the member filled in, and Kembali skips the form', async () => {
    answers({ '/member/7': { data: budi }, '/member': { data: [], meta } })
    vi.mocked(api.post).mockResolvedValue({ data: { message: 'ok', data: { id_aktivasi: 3 } } })
    const { wrapper, router } = await open(aktivasiPage, '/kasir/aktivasi?member=7')
    expect(text(wrapper)).toContain('26.12.7 · Budi')
    expect(text(wrapper)).toContain('Yoga · 4 sesi')

    const replace = vi.spyOn(router, 'push')
    await wrapper.find('form').trigger('submit')
    await flushPromises()
    await button(wrapper, 'Ya, aktivasi')!.trigger('click')
    await flushPromises()
    expect(api.post).toHaveBeenCalledWith('/aktivasi', expect.anything())
    expect(replace).toHaveBeenCalledWith(
      expect.objectContaining({ name: 'print.struk', replace: true }),
    )
  })

  it('FR-MEM-01 goes on to the new member after registering them', async () => {
    vi.mocked(api.post).mockResolvedValue({ data: { message: 'ok', data: budi } })
    const { wrapper, router } = await open(createPage, '/kasir/member/create')
    await wrapper.find('form').trigger('submit')
    await flushPromises()
    expect(router.currentRoute.value.path).toBe('/kasir/member/7')
  })

  it('FR-DEP-03 lists the day, its totals per kind, and opens a receipt again', async () => {
    answers({
      '/transaksi': {
        data: [
          {
            jenis: 'depositKelas',
            id: 9,
            no_struk: '26.12.9',
            jam: '09:30',
            id_member: 7,
            member_id: '26.12.7',
            nama_member: 'Budi',
            nama_kelas: 'Yoga',
            nominal: 500000,
            nama_pegawai: 'Kasir',
            status_pembatalan: null,
            alasan_pembatalan: null,
          },
        ],
        meta: {
          ...meta,
          tanggal: hariIni(),
          nominal: 3500000,
          ringkasan: [
            { jenis: 'aktivasi', jumlah: 1, nominal: 3000000 },
            { jenis: 'depositReguler', jumlah: 0, nominal: 0 },
            { jenis: 'depositKelas', jumlah: 1, nominal: 500000 },
          ],
        },
      },
    })
    const { wrapper, router } = await open(daftarPage, '/kasir/transaksi')
    expect(text(wrapper)).toContain('Rp 3.500.000Total · 2 transaksi')
    expect(text(wrapper)).toContain('Deposit kelas · Yoga')

    // Another day and "saya" go to the URL and to the API
    await wrapper.find('input[type=date]').setValue('2026-12-01')
    await flushPromises()
    await wrapper.find('input[type=checkbox]').setValue(true)
    await flushPromises()
    expect(router.currentRoute.value.query).toEqual({ tgl: '2026-12-01', saya: '1' })
    expect(vi.mocked(api.get).mock.lastCall![1]!.params).toMatchObject({
      tanggal: '2026-12-01',
      saya: 1,
    })

    await button(wrapper, 'Cetak struk')!.trigger('click')
    await flushPromises()
    expect(router.currentRoute.value.path).toBe('/print/struk/depositKelas/9')
  })

  it('FR-DEP-04 asks the MO to void a sale, with a reason, and shows where it stands', async () => {
    const row = {
      jenis: 'depositReguler',
      id: 4,
      no_struk: '26.12.4',
      jam: '09:30',
      nama_member: 'Budi',
      nama_kelas: null,
      nominal: 10000000,
      nama_pegawai: 'Kasir',
      status_pembatalan: null as number | null,
      alasan_pembatalan: null as string | null,
    }
    const dayMeta = { ...meta, tanggal: hariIni(), nominal: 0, ringkasan: [] }
    answers({ '/transaksi': { data: [row], meta: dayMeta } })
    vi.mocked(api.post).mockResolvedValue({ data: { message: 'Diajukan', data: {} } })
    const { wrapper } = await open(daftarPage, '/kasir/transaksi')

    await button(wrapper, 'Batalkan')!.trigger('click')
    await button(wrapper, 'Ajukan ke MO')!.trigger('click')
    expect(api.post).not.toHaveBeenCalled()
    expect(text(wrapper)).toContain('Tulis alasannya')

    answers({ '/transaksi': { data: [{ ...row, status_pembatalan: 0 }], meta: dayMeta } })
    await wrapper.find('#f-alasan').setValue('Salah ketik jumlah')
    await button(wrapper, 'Ajukan ke MO')!.trigger('click')
    await flushPromises()
    expect(api.post).toHaveBeenCalledWith('/pembatalan', {
      jenis: 'depositReguler',
      id_transaksi: 4,
      alasan: 'Salah ketik jumlah',
    })
    expect(text(wrapper)).toContain('Pembatalan menunggu MO')
    expect(button(wrapper, 'Batalkan')).toBeUndefined()
  })

  describe('FR-ATT-01 gym check-in', () => {
    const booking = (id: number, nama_member: string, slot_waktu: string, status = 0) => ({
      id_booking_gym: id,
      member_id: `26.12.${id}`,
      nama_member,
      tanggal: hariIni(),
      slot_waktu,
      status,
      id_presensi_gym: status ? id : null,
      no_struk: null,
    })

    beforeEach(() => {
      vi.useFakeTimers({ now: new Date(2026, 11, 14, 10, 40), toFake: ['Date'] })
      answers({
        '/presensiGym': {
          data: [
            booking(1, 'Budi', '09:00:00', 1),
            booking(2, 'Citra', '11:00:00'),
            booking(3, 'Dewi', '19:00:00'),
          ],
          meta,
        },
      })
      vi.mocked(api.put).mockResolvedValue({
        data: { message: 'ok', data: { id_presensi_gym: 40 } },
      })
    })

    it('finds a name, checks them in and stays on the page', async () => {
      const { wrapper, router } = await open(PresensiGym, '/kasir/transaksi')
      await wrapper.find('input').setValue('citra')
      expect(text(wrapper)).not.toContain('Dewi')

      await button(wrapper, 'Hadir')!.trigger('click') // starts in 20 minutes
      await flushPromises()
      expect(api.put).toHaveBeenCalledWith('/presensiGym/2', {})
      expect(text(wrapper)).toContain('1 dari 1 hadir')
      expect(button(wrapper, 'Struk')).toBeDefined()
      expect(router.currentRoute.value.name).toBe('kasir.transaksi')
    })

    it('asks first for a slot that is still hours away', async () => {
      const { wrapper } = await open(PresensiGym, '/kasir/transaksi')
      await wrapper.find('input').setValue('dewi')
      await button(wrapper, 'Hadir')!.trigger('click')
      await flushPromises()
      expect(api.put).not.toHaveBeenCalled()
      expect(text(wrapper)).toContain('Slot 19:00 belum mulai')

      await button(wrapper, 'Ya, catat hadir')!.trigger('click')
      await flushPromises()
      expect(api.put).toHaveBeenCalledWith('/presensiGym/3', {})
    })
  })
})
