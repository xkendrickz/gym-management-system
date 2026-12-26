import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import depositRegulerPage from '@/views/Kasir/Transaksi/depositRegulerPage.vue'
import api from '@/lib/axios'

vi.mock('@/lib/axios')
vi.mock('vue-toastification', () => ({
  useToast: () => ({ error: vi.fn(), success: vi.fn() }),
}))
const printStruk = vi.fn()
vi.mock('@/composables/usePrint', () => ({ usePrint: () => ({ printStruk }) }))

const MemberPicker = {
  emits: ['update:modelValue'],
  template: '<button type="button" class="pick" @click="$emit(\'update:modelValue\', 7)" />',
}

async function fill(sisa: number, jumlah: string) {
  vi.mocked(api.get).mockResolvedValue({
    data: {
      message: 'ok',
      data: {
        id_member: 7,
        member_id: '26.12.7',
        nama_member: 'Budi',
        sisa_deposit_reguler: sisa,
      },
    },
  })
  const wrapper = mount(depositRegulerPage, {
    global: { stubs: { MemberPicker, 'v-dialog': { template: '<div><slot /></div>' } } },
  })
  await wrapper.find('.pick').trigger('click')
  await wrapper.find('#f-jumlah-deposit-rp').setValue(jumlah)
  await wrapper.find('form').trigger('submit')
  await flushPromises()
  return wrapper
}

describe('depositRegulerPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    setActivePinia(createPinia())
    vi.mocked(api.post).mockResolvedValue({
      data: { message: 'ok', data: { id_deposit_reguler: 5 } },
    })
  })

  it('FR-DEP-01 shows the bonus and new balance, and saves only after a yes', async () => {
    const wrapper = await fill(500000, '6000000')
    expect(api.post).not.toHaveBeenCalled()
    const text = wrapper.text().replace(/\s/g, ' ')
    expect(text).toContain('Top up Rp 6.000.000?')
    expect(text).toContain('BonusRp 600.000')
    expect(text).toContain('Sisa deposit sesudahnyaRp 7.100.000')

    await wrapper
      .findAll('button')
      .find((b) => b.text() === 'Ya, proses')!
      .trigger('click')
    await flushPromises()
    expect(api.post).toHaveBeenCalledTimes(1)
    expect(printStruk).toHaveBeenCalledWith('depositReguler', 5, false)
  })

  it('FR-DEP-01 shows no bonus when the balance is under Rp 500.000', async () => {
    const wrapper = await fill(499999, '3000000')
    expect(wrapper.text().replace(/\s/g, ' ')).toContain('BonusRp 0')
  })

  it('asks for an amount above zero', async () => {
    const wrapper = await fill(0, '0')
    expect(wrapper.text()).toContain('Isi jumlah deposit.')
    expect(wrapper.text()).not.toContain('Ya, proses')
  })
})
