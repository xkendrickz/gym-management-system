import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { createRouter, createMemoryHistory } from 'vue-router'
import api from '@/lib/axios'
import MemberApp from '@/components/MemberApp.vue'
import NotifikasiPage from '@/components/NotifikasiPage.vue'

vi.mock('@/lib/axios')
vi.mock('vue-toastification', () => ({
  useToast: () => ({ error: vi.fn(), success: vi.fn() }),
}))

const meta = (belum_dibaca: number) => ({
  page: 1,
  per_page: 50,
  total: 2,
  last_page: 1,
  belum_dibaca,
})

const rows = [
  {
    id: 'b',
    judul: 'Kelas diliburkan',
    isi: 'Yoga Senin, 28 Des pukul 17:00 diliburkan. Rp 100.000 kembali ke deposit reguler Anda.',
    dibaca: false,
    tanggal: '2026-12-26 14:05:00',
  },
  { id: 'a', judul: 'Instruktur diganti', isi: 'x', dibaca: true, tanggal: '2026-12-20 09:00:00' },
]

function answer(data: object[], belum: number) {
  vi.mocked(api.get).mockResolvedValue({ data: { message: 'ok', data, meta: meta(belum) } })
}

async function openApp(path: string) {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/member', name: 'member.beranda', component: { template: '<p>Kelas</p>' } },
      { path: '/gym', name: 'member.gym', component: { template: '<p />' } },
      { path: '/riwayat', name: 'member.riwayat', component: { template: '<p />' } },
      { path: '/profil', name: 'member.profil', component: { template: '<p />' } },
      {
        path: '/notifikasi',
        name: 'member.notifikasi',
        meta: { title: 'Pemberitahuan' },
        component: NotifikasiPage,
      },
    ],
  })
  await router.push(path)
  const wrapper = mount(MemberApp, { global: { plugins: [router] } })
  await flushPromises()
  return { wrapper, router }
}

const lonceng = (w: Awaited<ReturnType<typeof openApp>>['wrapper']) =>
  w.find('a[href="/notifikasi"]').attributes('aria-label')

describe('Pemberitahuan', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    setActivePinia(createPinia())
    vi.mocked(api.put).mockResolvedValue({ data: { message: 'ok', data: null } })
  })

  it('FR-NOT-01 the bell counts unread notices, and opening the page reads them', async () => {
    answer(rows, 1)
    const { wrapper, router } = await openApp('/member')
    expect(lonceng(wrapper)).toBe('Pemberitahuan, 1 belum dibaca')
    expect(api.put).not.toHaveBeenCalled()

    await router.push('/notifikasi')
    await flushPromises()
    expect(wrapper.find('h1').text()).toBe('Pemberitahuan')
    expect(wrapper.text()).toContain('Rp 100.000 kembali ke deposit reguler Anda.')
    expect(wrapper.text()).toContain('Sabtu, 26 Des 14:05')
    expect(wrapper.findAll('.app-chip').map((c) => c.text())).toEqual(['Baru'])
    expect(api.put).toHaveBeenCalledWith('/me/notifikasi/baca', {})
    expect(lonceng(wrapper)).toBe('Pemberitahuan')
  })

  it('FR-NOT-01 says when there is nothing, and marks nothing', async () => {
    answer([], 0)
    const { wrapper } = await openApp('/notifikasi')
    expect(wrapper.text()).toContain('Belum ada pemberitahuan')
    expect(api.put).not.toHaveBeenCalled()
  })

  it('FR-NOT-01 counts again when the app comes back to the front', async () => {
    answer([], 0)
    const { wrapper } = await openApp('/member')
    answer(rows, 12)
    document.dispatchEvent(new Event('visibilitychange'))
    await flushPromises()
    expect(lonceng(wrapper)).toBe('Pemberitahuan, 12 belum dibaca')
    expect(wrapper.text()).toContain('9+')
  })
})
