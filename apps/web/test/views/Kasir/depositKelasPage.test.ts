import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { createRouter, createMemoryHistory } from 'vue-router'
import { VSelect } from 'vuetify/components'
import depositKelasPage from '@/views/Kasir/Transaksi/depositKelasPage.vue'
import MemberPicker from '@/components/MemberPicker.vue'
import api from '@/lib/axios'

vi.mock('@/lib/axios')
const toast = { error: vi.fn(), success: vi.fn() }
vi.mock('vue-toastification', () => ({ useToast: () => toast }))

const page = { template: '<div/>' }
const router = createRouter({
  history: createMemoryHistory(),
  routes: [
    { path: '/kasir/depositKelas', name: 'kasir.depositkelas', component: page },
    { path: '/print/struk/:type/:id', name: 'print.struk', component: page },
  ],
})

async function open() {
  const wrapper = mount(depositKelasPage, { global: { plugins: [router] } })
  await flushPromises()
  const [kelas, paket] = wrapper.findAllComponents(VSelect)
  return { wrapper, member: wrapper.findComponent(MemberPicker), kelas: kelas!, paket: paket! }
}

describe('Deposit kelas', () => {
  beforeEach(async () => {
    vi.clearAllMocks()
    setActivePinia(createPinia())
    vi.mocked(api.get).mockImplementation(async (url: string) => ({
      data: {
        message: 'ok',
        data: url === '/kelas' ? [{ id_kelas: 4, nama_kelas: 'Yoga', tarif: 150000 }] : [],
        meta: { page: 1, per_page: 20, total: 0, last_page: 1 },
      },
    }))
    await router.push('/kasir/depositKelas')
  })

  it('FR-DEP-02 sells a package of a class and opens its receipt', async () => {
    // The form is emptied after saving, so copy what was sent
    let sent: unknown
    vi.mocked(api.post).mockImplementation(async (url, body) => {
      sent = [url, { ...(body as object) }]
      return { data: { message: 'ok', data: { id_deposit_paket: 9 } } }
    })
    const { wrapper, member, kelas, paket } = await open()
    expect(wrapper.find('h1').text()).toBe('Deposit kelas')

    member.vm.$emit('update:modelValue', 7)
    kelas.vm.$emit('update:modelValue', 4)
    paket.vm.$emit('update:modelValue', 5)
    await flushPromises()
    expect(wrapper.text()).toMatch(/Total bayar\s*Rp\s?750\.000/)

    await wrapper.find('form').trigger('submit')
    await flushPromises()
    expect(sent).toEqual(['/depositKelas', { id_member: 7, id_kelas: 4, deposit: 5 }])
    expect(router.currentRoute.value.fullPath).toBe('/print/struk/depositKelas/9')
  })

  it('FR-DEP-02 shows what is missing', async () => {
    vi.mocked(api.post).mockRejectedValue({
      response: { data: { errors: { id_kelas: ['Kelas wajib dipilih.'] } } },
    })
    const { wrapper } = await open()
    await wrapper.find('form').trigger('submit')
    await flushPromises()
    expect(wrapper.text()).toContain('Kelas wajib dipilih.')
  })
})
