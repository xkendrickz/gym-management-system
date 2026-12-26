import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises, type VueWrapper } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import api from '@/lib/axios'
import { useAuthStore } from '@/stores/auth'
import { hariIni } from '@/lib/format'
import MemberKelas from '@/views/Member/KelasPage.vue'
import MemberGym from '@/views/Member/GymPage.vue'
import InstrukturKelas from '@/views/Instruktur/KelasPage.vue'
import InstrukturJadwal from '@/views/Instruktur/JadwalPage.vue'
import GuestJadwal from '@/views/Guest/JadwalPage.vue'

vi.mock('@/lib/axios')
const toast = { error: vi.fn(), success: vi.fn() }
vi.mock('vue-toastification', () => ({ useToast: () => toast }))

const RouterLink = { props: ['to'], template: '<a><slot /></a>' }

/** api.get answers by URL, as {data: {message, data}}. */
function answers(map: Record<string, unknown>) {
  vi.mocked(api.get).mockImplementation(async (url: string) => {
    if (!(url in map)) throw new Error(`unexpected GET ${url}`)
    return { data: { message: 'ok', data: map[url] } }
  })
}

const besok = hariIni(1)
const lusa = hariIni(2)

const session = (id: number, hari: string, status_jadwal = 0) => ({
  id_jadwal_harian: id,
  hari,
  jam: '08:00:00',
  id_kelas: 1,
  nama_kelas: `Kelas ${id}`,
  tarif: 150000,
  id_instruktur: 3,
  nama_instruktur: 'Sari',
  nama_instruktur_jadwal: 'Sari',
  id_instruktur_pengganti: null,
  nama_instruktur_pengganti: null,
  status_jadwal,
  label_status: null,
  keterangan: null,
  status_izin: null as number | null,
  sisa_tempat: 4,
  status: null,
})

const profile = {
  nama_member: 'Budi',
  status: 1,
  sisa_deposit_reguler: 500000,
  masa_aktif: '2027-06-01',
  paket: [],
  sisa_deposit_paket: 0,
  nama_kelas: null,
}

const paket = (id_kelas: number, berlaku_sampai: string) => ({
  id_deposit_paket: 1,
  id_kelas,
  nama_kelas: 'Yoga',
  jumlah_deposit_paket: 6,
  berlaku_sampai,
})

const stubs = { 'v-dialog': { template: '<div><slot /></div>' } }

async function clickText(wrapper: VueWrapper, label: string) {
  await wrapper
    .findAll('button')
    .find((b) => b.text() === label)!
    .trigger('click')
  await flushPromises()
}

describe('app screens', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    localStorage.clear()
    setActivePinia(createPinia())
    window.confirm = vi.fn(() => true)
  })

  describe('member', () => {
    beforeEach(() => useAuthStore().login({ id: 7, name: 'Budi', email: '' }, 't', 'member'))

    it('FR-BKG-03 books a session, and hides Booking where already booked or Libur', async () => {
      answers({
        '/me/member': profile,
        '/jadwalHarian': [session(1, besok), session(2, besok), session(3, lusa, 1)],
        '/me/bookingKelas': [
          {
            id_booking_kelas: 9,
            no_booking: 'BK9',
            jenis: 'reguler',
            harga: 150000,
            status: 0,
            id_jadwal_harian: 2,
            hari: besok,
            jam: '08:00:00',
            nama_kelas: 'Kelas 2',
            nama_instruktur: 'Sari',
          },
        ],
      })
      vi.mocked(api.post).mockResolvedValue({
        data: { message: 'Booking kelas berhasil.', data: {} },
      })

      const wrapper = mount(MemberKelas, { global: { stubs } })
      await flushPromises()

      const bookButtons = wrapper.findAll('button').filter((b) => b.text() === 'Booking')
      expect(bookButtons).toHaveLength(1)
      expect(wrapper.text()).toContain('Terdaftar')
      expect(wrapper.text()).toContain('Libur')

      await bookButtons[0]!.trigger('click')
      await flushPromises()
      expect(api.post).not.toHaveBeenCalled()
      expect(wrapper.text().replace(/\s/g, ' ')).toContain('Sisa deposit sesudahnyaRp 350.000')

      await clickText(wrapper, 'Ya, booking')
      expect(api.post).toHaveBeenCalledWith('/bookingKelas', { id_jadwal_harian: 1 })
      expect(toast.success).toHaveBeenCalledWith('Booking kelas berhasil.', expect.anything())
    })

    it.each([
      [
        'a package that is valid on the class date',
        { paket: [paket(1, lusa), paket(1, hariIni())] },
        '1 sesi paket Yoga',
      ],
      [
        'the deposit when the package ends before the class',
        { paket: [paket(1, hariIni())] },
        'Deposit Rp 150.000',
      ],
      [
        'the deposit when the package is for another class',
        { paket: [paket(2, lusa)] },
        'Deposit Rp 150.000',
      ],
    ])('FR-BKG-03 says it pays with %s', async (_, extra, expected) => {
      answers({
        '/me/member': { ...profile, ...extra },
        '/jadwalHarian': [session(1, besok)],
        '/me/bookingKelas': [],
      })
      const wrapper = mount(MemberKelas, { global: { stubs } })
      await flushPromises()
      await clickText(wrapper, 'Booking')
      expect(wrapper.text().replace(/\s/g, ' ')).toContain(`Bayar dengan${expected}`)
    })

    it.each([
      ['was never activated', { status: 0, masa_aktif: null }, 'belum aktif', 'Belum aktif'],
      ['has expired', { status: 0, masa_aktif: hariIni(-3) }, 'sudah tidak aktif', 'Belum aktif'],
      ['ends before the class', { masa_aktif: hariIni() }, 'Perpanjang di kasir', 'Lewat masa'],
    ])(
      'FR-BKG-03 sends a member to the kasir when the membership %s',
      async (_, extra, notice, chip) => {
        const map = {
          '/me/member': { ...profile, ...extra },
          '/jadwalHarian': [session(1, besok)],
          '/me/bookingKelas': [],
        }
        answers(map)
        const wrapper = mount(MemberKelas, { global: { stubs } })
        await flushPromises()
        expect(wrapper.text()).toContain(notice)
        expect(wrapper.text()).toContain(chip)
        expect(wrapper.findAll('button').map((b) => b.text())).toEqual(['Perbarui'])

        // Activated at the kasir while this screen was open
        answers({ ...map, '/me/member': profile })
        await clickText(wrapper, 'Perbarui')
        expect(wrapper.findAll('button').map((b) => b.text())).toEqual(['Booking'])
      },
    )

    it('FR-BKG-03 tells a member short of money why they cannot book', async () => {
      answers({
        '/me/member': { ...profile, sisa_deposit_reguler: 100000 },
        '/jadwalHarian': [session(1, besok)],
        '/me/bookingKelas': [],
      })
      const wrapper = mount(MemberKelas, { global: { stubs } })
      await flushPromises()
      await clickText(wrapper, 'Booking')
      expect(wrapper.text()).toContain('Tambah deposit di kasir')
      expect(wrapper.text()).not.toContain('Ya, booking')
    })

    it('FR-BKG-03 shows the places left and offers no Booking for a full class', async () => {
      answers({
        '/me/member': profile,
        '/jadwalHarian': [session(1, besok), { ...session(2, besok), sisa_tempat: 0 }],
        '/me/bookingKelas': [],
      })
      const wrapper = mount(MemberKelas, { global: { stubs } })
      await flushPromises()
      expect(wrapper.text()).toContain('Sisa 4 tempat')
      expect(wrapper.text()).toContain('Penuh')
      expect(wrapper.findAll('button').filter((b) => b.text() === 'Booking')).toHaveLength(1)
    })

    it('FR-BKG-01 closes the gym slots for an inactive member', async () => {
      answers({
        '/me/member': { ...profile, status: 0, masa_aktif: null },
        '/bookingGym/slots': [{ slot_waktu: '09:00:00', terisi: 1, kapasitas: 10, tersedia: true }],
        '/me/bookingGym': [],
      })
      const wrapper = mount(MemberGym)
      await flushPromises()
      expect(wrapper.find('button.slot').attributes('disabled')).toBeDefined()
      expect(wrapper.text()).toContain('Aktivasi di kasir')
    })

    it('FR-BKG-04 cancels a class booking and shows the API refusal when it is too late', async () => {
      answers({
        '/me/member': profile,
        '/jadwalHarian': [],
        '/me/bookingKelas': [
          {
            id_booking_kelas: 9,
            no_booking: 'BK9',
            jenis: 'paket',
            harga: 0,
            status: 0,
            id_jadwal_harian: 2,
            hari: besok,
            jam: '08:00:00',
            nama_kelas: 'Kelas 2',
            nama_instruktur: 'Sari',
          },
        ],
      })
      vi.mocked(api.delete).mockRejectedValue({
        response: { data: { message: 'Booking hanya bisa dibatalkan paling lambat H-1.' } },
      })

      const wrapper = mount(MemberKelas)
      await flushPromises()
      await wrapper
        .findAll('button')
        .find((b) => b.text() === 'Batal')!
        .trigger('click')
      await flushPromises()

      expect(api.delete).toHaveBeenCalledWith('/bookingKelas/9')
      expect(toast.error).toHaveBeenCalledWith(
        'Booking hanya bisa dibatalkan paling lambat H-1.',
        expect.anything(),
      )
    })

    it('FR-BKG-01 books a free gym slot on the chosen day; full slots cannot be picked', async () => {
      const slots = [
        { slot_waktu: '07:00:00', terisi: 10, kapasitas: 10, tersedia: false },
        { slot_waktu: '09:00:00', terisi: 2, kapasitas: 10, tersedia: true },
      ]
      answers({ '/me/member': profile, '/bookingGym/slots': slots, '/me/bookingGym': [] })
      vi.mocked(api.post).mockResolvedValue({
        data: { message: 'Booking gym berhasil.', data: {} },
      })

      const wrapper = mount(MemberGym)
      await flushPromises()

      const slotButtons = wrapper.findAll('button.slot')
      expect(slotButtons[0]!.attributes('disabled')).toBeDefined()
      expect(slotButtons[0]!.text()).toContain('Penuh')
      expect(slotButtons[1]!.text()).toContain('8 tempat')

      await slotButtons[1]!.trigger('click')
      await flushPromises()
      expect(api.post).toHaveBeenCalledWith('/bookingGym', {
        tanggal: hariIni(),
        slot_waktu: '09:00:00',
      })
    })

    it('FR-BKG-04 offers no Batal or Booking for a class that is today or has started', async () => {
      vi.useFakeTimers({ now: new Date(2026, 11, 12, 10, 0), toFake: ['Date'] })
      const at = (id: number, jam: string) => ({ ...session(id, '2026-12-12'), jam })
      answers({
        '/me/member': profile,
        '/jadwalHarian': [at(1, '09:00:00'), at(2, '11:00:00'), at(3, '17:00:00')],
        '/me/bookingKelas': [
          {
            id_booking_kelas: 9,
            no_booking: 'BK9',
            jenis: 'paket',
            harga: 0,
            status: 0,
            id_jadwal_harian: 3,
            hari: '2026-12-12',
            jam: '17:00:00',
            nama_kelas: 'Kelas 3',
            nama_instruktur: 'Sari',
            batas_batal: '2026-12-12 09:55:00',
            oleh_kasir: false,
          },
        ],
      })
      const wrapper = mount(MemberKelas)
      await flushPromises()
      vi.useRealTimers()

      const buttons = wrapper.findAll('button').map((b) => b.text())
      expect(buttons).toEqual(['Booking'])
      expect(wrapper.text()).toContain('Sudah mulai')
    })

    it('FR-BKG-04 lets a class of today go within ten minutes of booking it', async () => {
      vi.useFakeTimers({ now: new Date(2026, 11, 12, 10, 0), toFake: ['Date'] })
      answers({
        '/me/member': profile,
        '/jadwalHarian': [],
        '/me/bookingKelas': [
          {
            id_booking_kelas: 9,
            no_booking: 'BK9',
            jenis: 'reguler',
            harga: 50000,
            status: 0,
            id_jadwal_harian: 3,
            hari: '2026-12-12',
            jam: '17:00:00',
            nama_kelas: 'Yoga',
            nama_instruktur: 'Sari',
            batas_batal: '2026-12-12 10:08:00',
            oleh_kasir: true,
          },
        ],
      })
      const wrapper = mount(MemberKelas)
      await flushPromises()
      vi.useRealTimers()

      expect(wrapper.findAll('button').map((b) => b.text())).toEqual(['Batal'])
      expect(wrapper.text()).toContain('Bisa dibatalkan sampai 10:08')
      expect(wrapper.text()).toContain('dibooking kasir')
    })

    it('FR-BKG-02 shows a gym visit of today and closes the other slots', async () => {
      answers({
        '/me/member': profile,
        '/bookingGym/slots': [{ slot_waktu: '09:00:00', terisi: 1, kapasitas: 10, tersedia: true }],
        '/me/bookingGym': [
          {
            id_booking_gym: 4,
            id_member: 7,
            tanggal: hariIni(),
            slot_waktu: '07:00:00',
            status: 1,
          },
        ],
      })
      const wrapper = mount(MemberGym)
      await flushPromises()
      expect(wrapper.find('button.slot').attributes('disabled')).toBeDefined()
      expect(wrapper.text()).toContain('Hadir')
      expect(wrapper.findAll('button').some((b) => b.text() === 'Batal')).toBe(false)
    })

    it('FR-BKG-02 allows one gym booking a day', async () => {
      answers({
        '/me/member': profile,
        '/bookingGym/slots': [{ slot_waktu: '09:00:00', terisi: 1, kapasitas: 10, tersedia: true }],
        '/me/bookingGym': [
          {
            id_booking_gym: 4,
            id_member: 7,
            tanggal: hariIni(),
            slot_waktu: '07:00:00',
            status: 0,
          },
        ],
      })
      const wrapper = mount(MemberGym)
      await flushPromises()
      expect(wrapper.find('button.slot').attributes('disabled')).toBeDefined()
      expect(wrapper.text()).toContain('Satu booking per hari')
    })
  })

  describe('instructor', () => {
    beforeEach(() => useAuthStore().login({ id: 3, name: 'Sari', email: '' }, 't', 'instruktur'))

    it("FR-ATT-02 marks a participant present in today's session", async () => {
      answers({
        '/me/jadwal': [session(1, hariIni())],
        '/me/peserta': [
          {
            id_booking_kelas: 11,
            id_jadwal_harian: 1,
            jam: '08:00:00',
            nama_kelas: 'Yoga',
            nama_instruktur: 'Sari',
            nama_member: 'Budi',
            jenis: 'paket',
            status: 0,
          },
          {
            id_booking_kelas: 12,
            id_jadwal_harian: 1,
            jam: '08:00:00',
            nama_kelas: 'Yoga',
            nama_instruktur: 'Sari',
            nama_member: 'Ani',
            jenis: 'reguler',
            status: 1,
          },
        ],
      })
      vi.mocked(api.put).mockResolvedValue({
        data: { message: 'Presensi Kelas berhasil dicatat.', data: null },
      })

      const wrapper = mount(InstrukturKelas)
      await flushPromises()
      expect(wrapper.text()).toContain('1 dari 2 peserta hadir')

      await wrapper
        .findAll('button')
        .find((b) => b.text() === 'Hadir')!
        .trigger('click')
      await flushPromises()
      expect(api.put).toHaveBeenCalledWith('/presensiKelas/11', {})
      expect(wrapper.text()).toContain('2 dari 2 peserta hadir')
    })

    it('FR-ATT-02 lists every class of today, also without participants', async () => {
      const today = hariIni()
      answers({
        '/me/jadwal': [
          session(1, today),
          session(2, today, 1),
          // Taught by a substitute, and tomorrow's
          { ...session(3, today, 2), id_instruktur_pengganti: 9 },
          session(4, besok),
          // Standing in for someone else
          { ...session(5, today, 2), id_instruktur: 9, id_instruktur_pengganti: 3 },
        ],
        '/me/peserta': [],
      })
      const wrapper = mount(InstrukturKelas)
      await flushPromises()
      expect(wrapper.findAll('h2').map((h) => h.text())).toEqual(['Kelas 1', 'Kelas 2', 'Kelas 5'])
      expect(wrapper.text().match(/Belum ada peserta/g)).toHaveLength(2)
      expect(wrapper.text()).toContain('Kelas diliburkan')
    })

    it('FR-LEV-01 offers leave only for future sessions that take place', async () => {
      answers({ '/me/jadwal': [session(1, hariIni()), session(2, besok), session(3, lusa, 1)] })
      const wrapper = mount(InstrukturJadwal, { global: { stubs: { 'v-dialog': true } } })
      await flushPromises()

      expect(wrapper.findAll('button').filter((b) => b.text() === 'Ajukan izin')).toHaveLength(1)
    })

    it.each([
      ['pending', { status_izin: 0 }, 'Menunggu keputusan MO', []],
      ['rejected', { status_izin: 2 }, 'Izin ditolak', ['Ajukan lagi']],
      ['approved as Libur', { status_izin: 1, status_jadwal: 1 }, 'kelas diliburkan', []],
      [
        'approved with a substitute',
        {
          status_izin: 1,
          status_jadwal: 2,
          id_instruktur_pengganti: 9,
          nama_instruktur_pengganti: 'Oki',
        },
        'Izin disetujui, digantikan oleh Oki',
        [],
      ],
    ])('FR-LEV-01 shows a %s leave request', async (_, extra, text, buttons) => {
      answers({ '/me/jadwal': [{ ...session(1, besok), ...extra }] })
      const wrapper = mount(InstrukturJadwal, { global: { stubs: { 'v-dialog': true } } })
      await flushPromises()
      expect(wrapper.text()).toContain(text)
      expect(wrapper.findAll('button').map((b) => b.text())).toEqual(buttons)
    })
  })

  it('shows guests the weekly schedule by weekday', async () => {
    answers({
      '/jadwalUmum/publik': [
        {
          hari: 'tuesday',
          jam: '09:00:00',
          nama_kelas: 'Zumba',
          tarif: 100000,
          nama_instruktur: 'Sari',
        },
        {
          hari: 'monday',
          jam: '08:00:00',
          nama_kelas: 'Yoga',
          tarif: 150000,
          nama_instruktur: 'Andi',
        },
      ],
    })
    const wrapper = mount(GuestJadwal, { global: { stubs: { RouterLink } } })
    await flushPromises()
    const text = wrapper.text()
    expect(text.indexOf('Senin')).toBeLessThan(text.indexOf('Selasa'))
    expect(text).toContain('Rp 150.000')
  })
})
