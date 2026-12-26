import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest'
import { mount, flushPromises, type VueWrapper } from '@vue/test-utils'
import { VAutocomplete, VSelect } from 'vuetify/components'
import api from '@/lib/axios'
import BookingMember from '@/components/BookingMember.vue'

vi.mock('@/lib/axios')
vi.mock('vue-toastification', () => ({
  useToast: () => ({ error: vi.fn(), success: vi.fn() }),
}))

const budi = {
  id_member: 7,
  nama_member: 'Budi',
  status: 1,
  masa_aktif: '2027-06-01',
  sisa_deposit_reguler: 450000,
  paket: [],
} as never

const sesi = {
  id_jadwal_harian: 31,
  id_kelas: 1,
  nama_kelas: 'Yoga',
  hari: '2026-12-28',
  jam: '08:00:00',
  tarif: 50000,
  nama_instruktur: 'Sari',
  status_jadwal: 0,
  sisa_tempat: 4,
}

const gymHariIni = {
  id_booking_gym: 3,
  id_member: 7,
  tanggal: '2026-12-26',
  slot_waktu: '09:00:00',
  status: 0,
  oleh_kasir: true,
}

async function open(booking: { gym: object[]; kelas: object[] }) {
  const map: Record<string, unknown> = {
    '/member/7/booking': booking,
    '/bookingGym/slots': [
      { slot_waktu: '07:00:00', terisi: 0, kapasitas: 10, tersedia: false },
      { slot_waktu: '09:00:00', terisi: 2, kapasitas: 10, tersedia: true },
    ],
    '/jadwalHarian': [sesi, { ...sesi, id_jadwal_harian: 32, status_jadwal: 1 }],
  }
  vi.mocked(api.get).mockImplementation(async (url: string) => ({
    data: { message: 'ok', data: map[url] },
  }))
  const wrapper = mount(BookingMember, {
    props: { member: budi },
    global: { stubs: { 'v-dialog': { template: '<div><slot /></div>' } } },
  })
  await flushPromises()
  return wrapper
}

const click = async (w: VueWrapper, label: string, at = 0) => {
  await w
    .findAll('button')
    .filter((b) => b.text() === label)
    .at(at)!
    .trigger('click')
  await flushPromises()
}

describe('BookingMember', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    vi.useFakeTimers({ toFake: ['Date'], now: new Date('2026-12-26T09:20:00') })
    vi.mocked(api.post).mockResolvedValue({ data: { message: 'ok', data: {} } })
    vi.mocked(api.put).mockResolvedValue({ data: { message: 'ok', data: {} } })
    vi.mocked(api.delete).mockResolvedValue({ data: { message: 'ok', data: null } })
  })
  afterEach(() => vi.useRealTimers())

  it('FR-BKG-05 books an open gym slot for the member, only once one is picked', async () => {
    const wrapper = await open({ gym: [], kelas: [] })
    await click(wrapper, 'Booking gym')
    await click(wrapper, 'Booking')
    expect(api.post).not.toHaveBeenCalled()
    expect(wrapper.text()).toContain('Pilih slot.')

    const pilih = wrapper.findAllComponents(VSelect).find((s) => s.props('placeholder'))!
    expect(pilih.props('items')).toEqual([{ title: '09:00 · sisa 8 tempat', value: '09:00:00' }])
    await pilih.setValue('09:00:00')
    await click(wrapper, 'Booking')
    expect(api.post).toHaveBeenCalledWith('/bookingGym', {
      tanggal: '2026-12-26',
      slot_waktu: '09:00:00',
      id_member: 7,
    })
    expect(wrapper.emitted('ubah')).toHaveLength(1)
  })

  it('FR-BKG-05 books a class for the member and says what pays for it', async () => {
    const wrapper = await open({ gym: [], kelas: [] })
    await click(wrapper, 'Booking kelas')
    const pilih = wrapper.findComponent(VAutocomplete)
    expect(pilih.props('items')).toHaveLength(1)
    await pilih.setValue(31)
    expect(wrapper.text()).toMatch(/Bayar denganDeposit Rp\s50\.000/)
    await click(wrapper, 'Booking', 1)
    expect(api.post).toHaveBeenCalledWith('/bookingKelas', { id_jadwal_harian: 31, id_member: 7 })
  })

  it('FR-BKG-05 checks in a visit of today, and cancels a class still in time', async () => {
    const wrapper = await open({
      gym: [gymHariIni],
      kelas: [
        {
          id_booking_kelas: 5,
          jenis: 'reguler',
          harga: 50000,
          status: 0,
          hari: '2026-12-28',
          jam: '08:00:00',
          nama_kelas: 'Yoga',
          batas_batal: '2026-12-28 00:00:00',
        },
      ],
    })
    await click(wrapper, 'Catat hadir')
    expect(api.put).toHaveBeenCalledWith('/presensiGym/3', {})

    await click(wrapper, 'Batalkan')
    await click(wrapper, 'Ya, batalkan')
    expect(api.delete).toHaveBeenCalledWith('/bookingKelas/5')
  })
})
