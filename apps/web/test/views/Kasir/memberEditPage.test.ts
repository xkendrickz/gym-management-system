import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createRouter, createMemoryHistory } from 'vue-router'
import editPage from '@/views/Kasir/Member/editPage.vue'
import api from '@/lib/axios'

vi.mock('@/lib/axios')
vi.mock('vue-toastification', () => ({
  useToast: () => ({ error: vi.fn(), success: vi.fn() }),
}))

const router = createRouter({
  history: createMemoryHistory(),
  routes: [
    { path: '/kasir/member/edit/:id', name: 'kasir.member.edit', component: editPage },
    { path: '/kasir/member', name: 'kasir.member.index', component: { template: '<div/>' } },
  ],
})

const budi = {
  nama_member: 'Budi',
  email: 'budi@x.id',
  telepon: '081234567',
  alamat: 'Jl. A',
  tanggal_lahir: '1998-08-17',
}

describe('Member editPage', () => {
  beforeEach(async () => {
    vi.clearAllMocks()
    vi.mocked(api.get).mockResolvedValue({ data: { message: 'ok', data: budi } })
    vi.mocked(api.put).mockResolvedValue({ data: { message: 'ok', data: null } })
    await router.push('/kasir/member/edit/7')
  })

  it.each(['', 'passwordbaru'])(
    'FR-MEM-02 saves the details with the new password "%s"',
    async (password) => {
      const wrapper = mount(editPage, { global: { plugins: [router] } })
      await flushPromises()
      if (password) await wrapper.find('#f-password-baru').setValue(password)
      await wrapper.find('form').trigger('submit')
      await flushPromises()
      expect(api.put).toHaveBeenCalledWith('/member/7', { ...budi, password })
    },
  )
})
