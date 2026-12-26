import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import aktivasiPage from '@/views/Kasir/Transaksi/aktivasiPage.vue'
import api from '@/lib/axios'
import { hariIni, tanggal } from '@/lib/format'

vi.mock('@/lib/axios')
vi.mock('vue-toastification', () => ({
  useToast: () => ({ error: vi.fn(), success: vi.fn() }),
}))
const printStruk = vi.fn()
vi.mock('@/composables/usePrint', () => ({ usePrint: () => ({ printStruk }) }))

const MemberPicker = {
  props: ['modelValue', 'errorMessages'],
  emits: ['update:modelValue'],
  template:
    '<div><button type="button" class="pick" @click="$emit(\'update:modelValue\', 7)" />{{ errorMessages }}</div>',
}

function mountPage(masa_aktif: string | null) {
  vi.mocked(api.get).mockResolvedValue({
    data: {
      message: 'ok',
      data: { id_member: 7, member_id: '26.12.7', nama_member: 'Budi', masa_aktif },
    },
  })
  return mount(aktivasiPage, {
    global: { stubs: { MemberPicker, 'v-dialog': { template: '<div><slot /></div>' } } },
  })
}

describe('aktivasiPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    setActivePinia(createPinia())
    vi.mocked(api.post).mockResolvedValue({ data: { message: 'ok', data: { id_aktivasi: 3 } } })
  })

  it('FR-MEM-04 activates only after the kasir confirms', async () => {
    const wrapper = mountPage(null)
    await wrapper.find('.pick').trigger('click')
    await wrapper.find('form').trigger('submit')
    await flushPromises()
    expect(api.post).not.toHaveBeenCalled()
    expect(wrapper.text()).toContain('Aktivasi Budi?')
    expect(wrapper.text()).toContain('Tidak aktif')

    await wrapper
      .findAll('button')
      .find((b) => b.text() === 'Ya, aktivasi')!
      .trigger('click')
    await flushPromises()
    expect(api.post).toHaveBeenCalledTimes(1)
    expect(printStruk).toHaveBeenCalledWith('aktivasi', 3, false)
  })

  it('FR-MEM-04 warns when the member is still active', async () => {
    const wrapper = mountPage(hariIni(30))
    await wrapper.find('.pick').trigger('click')
    await wrapper.find('form').trigger('submit')
    await flushPromises()
    expect(wrapper.text()).toContain(`sampai ${tanggal(hariIni(30))}`)
    expect(wrapper.text()).toContain('ditambah satu tahun lagi')
  })

  it('asks for a member first', async () => {
    const wrapper = mountPage(null)
    await wrapper.find('form').trigger('submit')
    await flushPromises()
    expect(api.get).not.toHaveBeenCalled()
    expect(wrapper.text()).toContain('Pilih member terlebih dahulu.')
  })
})
