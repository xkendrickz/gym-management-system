import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises, type VueWrapper } from '@vue/test-utils'
import pembatalanPage from '@/views/manajerOperasional/Pembatalan/indexPage.vue'
import api from '@/lib/axios'

vi.mock('@/lib/axios')
vi.mock('vue-toastification', () => ({
  useToast: () => ({ error: vi.fn(), success: vi.fn() }),
}))

const deposit = {
  id_pembatalan: 3,
  jenis: 'depositReguler',
  id_transaksi: 4,
  no_struk: '26.12.4',
  tanggal: '2026-12-26',
  nama_kelas: null,
  nominal: 10000000,
  bonus: 900000,
  id_member: 7,
  member_id: '26.12.7',
  nama_member: 'Budi',
  sisa_deposit_reguler: 11900000,
  nama_pegawai: 'Dewi',
  alasan: 'Seharusnya Rp 1.000.000',
  status: 0,
  diajukan_oleh: 'Dewi',
}

async function open(row: object) {
  vi.mocked(api.get).mockImplementation(async (_url, config) => {
    const pending = (config?.params as { status?: string })?.status === '0'
    return {
      data: {
        message: 'ok',
        data: pending ? [row] : [],
        meta: { page: 1, per_page: 50, total: 1, last_page: 1 },
      },
    }
  })
  const wrapper = mount(pembatalanPage, {
    global: { stubs: { 'v-dialog': { template: '<div class="dialog"><slot /></div>' } } },
  })
  await flushPromises()
  return wrapper
}

const click = async (wrapper: VueWrapper, label: string) => {
  await wrapper
    .findAll('button')
    .find((b) => b.text() === label)!
    .trigger('click')
  await flushPromises()
}

describe('Pembatalan page', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    vi.mocked(api.put).mockResolvedValue({ data: { message: 'ok', data: null } })
  })

  it('FR-DEP-05 shows what comes off the balance, bonus included, before voiding', async () => {
    const wrapper = await open(deposit)
    expect(wrapper.text()).toContain('Seharusnya Rp 1.000.000')
    await click(wrapper, 'Setujui')
    expect(api.put).not.toHaveBeenCalled()
    expect(wrapper.find('.dialog').text()).toContain('Ditarik dari saldoRp 10.900.000')

    await click(wrapper, 'Ya, batalkan transaksi')
    expect(api.put).toHaveBeenCalledWith('/pembatalan/3', { status: 1 })
  })

  it('FR-DEP-05 warns when the member already spent the balance, and can reject', async () => {
    const wrapper = await open({ ...deposit, sisa_deposit_reguler: 500000 })
    await click(wrapper, 'Setujui')
    expect(wrapper.find('.dialog').text()).toContain('Saldo member tidak cukup')
    await click(wrapper, 'Tolak')
    expect(api.put).toHaveBeenCalledWith('/pembatalan/3', { status: 2 })
  })
})
