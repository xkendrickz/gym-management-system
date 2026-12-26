import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import api from '@/lib/axios'
import PesertaDialog from '@/components/PesertaDialog.vue'

vi.mock('@/lib/axios')
vi.mock('vue-toastification', () => ({
  useToast: () => ({ error: vi.fn(), success: vi.fn() }),
}))

const sesi = { id_jadwal_harian: 31, nama_kelas: 'Yoga', hari: '2026-12-27', jam: '08:00:00' }
const budi = {
  id_booking_kelas: 1,
  member_id: '26.12.1',
  nama_member: 'Budi',
  telepon: '0811',
  status: 0,
}

async function open(data: object[], catat = false) {
  vi.mocked(api.get).mockResolvedValue({ data: { message: 'ok', data } })
  const wrapper = mount(PesertaDialog, {
    props: { sesi, catat },
    global: { stubs: { 'v-dialog': { template: '<div><slot /></div>' } } },
  })
  await flushPromises()
  return wrapper
}

describe('PesertaDialog', () => {
  beforeEach(() => vi.clearAllMocks())

  it('FR-SCH-04 lists who booked a class with a number to call', async () => {
    const wrapper = await open([budi])
    expect(api.get).toHaveBeenCalledWith('/jadwalHarian/31/peserta', expect.anything())
    expect(wrapper.text()).toContain('Peserta Yoga')
    expect(wrapper.find('a').attributes('href')).toBe('tel:0811')
    expect(wrapper.text()).not.toContain('diliburkan')
  })

  it('FR-SCH-04 says that a Libur class cancelled these bookings', async () => {
    const wrapper = await open([{ ...budi, status: 3 }])
    expect(wrapper.text()).toContain('Kelas diliburkan')
  })

  it('FR-ATT-07 lets the MO mark a member the instructor missed', async () => {
    vi.mocked(api.put).mockResolvedValue({ data: { message: 'ok', data: null } })
    const wrapper = await open([budi], true)
    await wrapper.find('button[aria-label="Catat Budi hadir"]').trigger('click')
    await flushPromises()
    expect(api.put).toHaveBeenCalledWith('/presensiKelas/1', {})
    expect(wrapper.find('.app-chip').text()).toBe('Hadir')
    expect(wrapper.emitted('tercatat')).toHaveLength(1)
  })

  it('says so when nobody booked, and when loading fails', async () => {
    expect((await open([])).text()).toContain('Belum ada member yang booking.')

    vi.mocked(api.get).mockRejectedValue(new Error('offline'))
    const wrapper = mount(PesertaDialog, {
      props: { sesi },
      global: { stubs: { 'v-dialog': { template: '<div><slot /></div>' } } },
    })
    await flushPromises()
    expect(wrapper.text()).toContain('Daftar peserta gagal dimuat.')
  })
})
