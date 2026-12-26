import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises, type VueWrapper } from '@vue/test-utils'
import { VSelect } from 'vuetify/components'
import izinPage from '@/views/manajerOperasional/Izin/indexPage.vue'
import api from '@/lib/axios'

vi.mock('@/lib/axios')
const toast = { error: vi.fn(), success: vi.fn() }
vi.mock('vue-toastification', () => ({ useToast: () => toast }))

const izin = {
  id_izin: 5,
  id_instruktur: 1,
  nama_instruktur: 'Sari',
  id_jadwal_harian: 31,
  nama_kelas: 'Yoga',
  jam: '08:00:00',
  jumlah_booking: 5,
  detail_izin: 'Sakit',
  tanggal_izin: '2026-12-27',
  konfirmasi: 0,
}

async function open() {
  vi.mocked(api.get).mockImplementation(async (url: string, config) => {
    const pending = (config?.params as { konfirmasi?: string })?.konfirmasi === '0'
    const data =
      url === '/instruktur'
        ? [
            { id_instruktur: 1, nama_instruktur: 'Sari' },
            { id_instruktur: 2, nama_instruktur: 'Andi' },
          ]
        : pending
          ? [{ ...izin }]
          : []
    return {
      data: { message: 'ok', data, meta: { page: 1, per_page: 50, total: 1, last_page: 1 } },
    }
  })
  const wrapper = mount(izinPage, {
    global: { stubs: { 'v-dialog': { template: '<div class="dialog"><slot /></div>' } } },
  })
  await flushPromises()
  return wrapper
}

const click = async (wrapper: VueWrapper, label: string) => {
  await wrapper
    .findAll('button')
    .filter((b) => b.text() === label)
    .at(-1)!
    .trigger('click')
  await flushPromises()
}

describe('Izin page', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    vi.mocked(api.put).mockResolvedValue({ data: { message: 'ok', data: null } })
  })

  it('FR-LEV-03 cancels a class only after a yes, and says how many booked it', async () => {
    const wrapper = await open()
    await click(wrapper, 'Liburkan kelas')
    expect(api.put).not.toHaveBeenCalled()
    expect(wrapper.find('.dialog').text()).toContain('Liburkan Yoga?')
    expect(wrapper.find('.dialog').text()).toContain('5 member sudah booking')

    await click(wrapper, 'Ya, liburkan')
    expect(api.put).toHaveBeenCalledWith('/izin/5', {
      konfirmasi: 1,
      id_instruktur_pengganti: null,
    })
    expect(wrapper.text()).toContain('Tidak ada pengajuan baru.')
  })

  it('FR-LEV-03 never cancels the class when no substitute was picked', async () => {
    const wrapper = await open()
    await click(wrapper, 'Tunjuk pengganti')
    await click(wrapper, 'Tunjuk pengganti')
    expect(api.put).not.toHaveBeenCalled()
    expect(wrapper.text()).toContain('Pilih instruktur pengganti.')

    wrapper.findComponent(VSelect).vm.$emit('update:modelValue', 2)
    await click(wrapper, 'Tunjuk pengganti')
    expect(api.put).toHaveBeenCalledWith('/izin/5', {
      konfirmasi: 1,
      id_instruktur_pengganti: 2,
    })
  })
})
