import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createRouter, createMemoryHistory } from 'vue-router'
import { createPinia, setActivePinia } from 'pinia'
import LoginPage from '@/components/LoginPage.vue'
import api from '@/lib/axios'

vi.mock('@/lib/axios')

vi.mock('vue-toastification', () => ({
  useToast: () => ({
    error: vi.fn(),
    success: vi.fn(),
  }),
}))

const page = { template: '<div/>' }
const router = createRouter({
  history: createMemoryHistory(),
  routes: [
    { path: '/', name: 'login', component: LoginPage },
    { path: '/jadwal', name: 'jadwal', component: page },
    { path: '/admin', name: 'admin.beranda', component: page },
    { path: '/mo', name: 'mo.beranda', component: page },
    { path: '/kasir', name: 'kasir.beranda', component: page },
    { path: '/member', name: 'member.beranda', component: page },
    { path: '/instruktur', name: 'instruktur.beranda', component: page },
  ],
})

const pegawai = (id_role: number, nama_pegawai: string) => ({
  id_pegawai: 1,
  id_role,
  nama_pegawai,
  tanggal_lahir: null,
  username: 'u',
})

function answer(role: string, user: object) {
  return { data: { data: { token: 'test-token', expires_at: '', userType: '', role, user } } }
}

async function signIn(username = 'user', password = 'secret') {
  const wrapper = mount(LoginPage, { global: { plugins: [router, createPinia()] } })
  const [usernameInput, passwordInput] = wrapper.findAll('input')
  await usernameInput!.setValue(username)
  await passwordInput!.setValue(password)
  await wrapper.find('form').trigger('submit')
  await flushPromises()
  await router.isReady()
  return wrapper
}

describe('LoginPage', () => {
  beforeEach(async () => {
    vi.clearAllMocks()
    localStorage.clear()
    setActivePinia(createPinia())
    await router.push('/')
    await router.isReady()
  })

  it('NFR-SEC-06 shows no account names or passwords', () => {
    const wrapper = mount(LoginPage, { global: { plugins: [router, createPinia()] } })
    expect(wrapper.text()).not.toMatch(/admin123|mo123|kasir123|Demo Credentials/i)
  })

  it('renders login form and a link to the guest schedule', () => {
    const wrapper = mount(LoginPage, { global: { plugins: [router, createPinia()] } })
    expect(wrapper.find('input').exists()).toBe(true)
    expect(wrapper.find('button').exists()).toBe(true)
    expect(wrapper.find('a[href="/jadwal"]').exists()).toBe(true)
  })

  it('FR-AUT-01 signs in through the one login endpoint', async () => {
    vi.mocked(api.post).mockResolvedValue(answer('admin', pegawai(1, 'Admin Test')))
    await signIn('admin01', 'password123')
    expect(api.post).toHaveBeenCalledWith('/login', {
      username: 'admin01',
      password: 'password123',
    })
  })

  it.each([
    ['admin', 'admin.beranda'],
    ['mo', 'mo.beranda'],
    ['kasir', 'kasir.beranda'],
  ])('FR-AUT-04 sends %s to their dashboard', async (role, route) => {
    vi.mocked(api.post).mockResolvedValue(answer(role, pegawai(1, 'Staff')))
    await signIn()
    expect(router.currentRoute.value.name).toBe(route)
    expect(localStorage.getItem('role')).toBe(role)
  })

  it('leaves the browser Back button alone', async () => {
    window.onpopstate = null
    const pushState = vi.spyOn(window.history, 'pushState')
    mount(LoginPage, { global: { plugins: [router, createPinia()] } })
    expect(window.onpopstate).toBeNull()
    expect(pushState).not.toHaveBeenCalled()
  })

  it('FR-AUT-02 sends a member to the member screens and keeps their id', async () => {
    vi.mocked(api.post).mockResolvedValue(
      answer('member', {
        id_member: 7,
        nama_member: 'Budi',
        email: 'b@x.id',
        username: 'budi',
        status: 1,
      }),
    )
    await signIn()
    expect(router.currentRoute.value.name).toBe('member.beranda')
    expect(JSON.parse(localStorage.getItem('user')!)).toEqual({
      id: 7,
      name: 'Budi',
      email: 'b@x.id',
    })
  })

  it('FR-AUT-02 sends an instructor to the instructor screens', async () => {
    vi.mocked(api.post).mockResolvedValue(
      answer('instruktur', {
        id_instruktur: 3,
        nama_instruktur: 'Sari',
        tanggal_lahir: null,
        username: 'sari',
      }),
    )
    await signIn()
    expect(router.currentRoute.value.name).toBe('instruktur.beranda')
    expect(JSON.parse(localStorage.getItem('user')!).id).toBe(3)
  })

  it('shows error alert on failed login', async () => {
    vi.mocked(api.post).mockRejectedValue({
      response: { status: 401, data: { message: 'Username atau password salah.' } },
    })
    const wrapper = await signIn()
    expect(wrapper.text()).toContain('Username atau password salah.')
    expect(router.currentRoute.value.name).toBe('login')
  })

  it.each([
    ['the server cannot be reached', { message: 'Network Error' }, 'Server tidak bisa dihubungi'],
    ['the server fails', { response: { status: 500 } }, 'Server sedang bermasalah'],
    [
      'sign-in is locked',
      { response: { status: 429, data: { message: 'Coba lagi dalam 42 detik.' } } },
      'Coba lagi dalam 42 detik.',
    ],
  ])('does not blame the password when %s', async (_, error, message) => {
    vi.mocked(api.post).mockRejectedValue(error)
    const wrapper = await signIn()
    expect(wrapper.text()).toContain(message)
    expect(wrapper.text()).not.toContain('password salah')
  })
})
