import { describe, it, expect, vi, beforeEach } from 'vitest'
import { defineComponent, h } from 'vue'
import { flushPromises, mount } from '@vue/test-utils'
import { createMemoryHistory, createRouter } from 'vue-router'
import { useDelete, useList } from '@/composables/useList'
import { kelas, me } from '@/api'
import api from '@/lib/axios'

type Row = { id_kelas: number; nama_kelas: string }

vi.mock('@/lib/axios')
vi.mock('vue-toastification', () => ({
  useToast: () => ({ error: vi.fn(), success: vi.fn() }),
}))

// helper: mounts a real component so onMounted fires
function withSetup<T>(composable: () => T): T {
  let result: T
  const TestComponent = defineComponent({
    setup() {
      result = composable()
      return () => h('div')
    },
  })
  mount(TestComponent)
  return result!
}

describe('useList', () => {
  beforeEach(() => {
    vi.mocked(api.get).mockResolvedValue({
      data: {
        data: [
          { id_kelas: 1, nama_kelas: 'Yoga', tarif: 50000 },
          { id_kelas: 2, nama_kelas: 'Zumba', tarif: 75000 },
        ],
      },
    })
  })

  it('loads data on mount', async () => {
    const { items, loading } = withSetup(() => useList((q) => kelas.list(q)))

    await new Promise((r) => setTimeout(r, 0))

    expect(items.value).toHaveLength(2)
    expect(loading.value).toBe(false)
  })

  it('NFR-PRF-01 asks the API for one page and searches on the server', async () => {
    vi.useFakeTimers()
    vi.mocked(api.get).mockResolvedValue({
      data: {
        data: [{ id_kelas: 1, nama_kelas: 'Yoga' }],
        meta: { page: 1, per_page: 50, total: 120, last_page: 3 },
      },
    })
    const { search, page, lastPage, total } = withSetup(() => useList((q) => kelas.list(q)))
    await vi.runAllTimersAsync()

    expect(api.get).toHaveBeenLastCalledWith('/kelas', {
      params: { page: 1, per_page: 50, search: undefined },
    })
    expect(lastPage.value).toBe(3)
    expect(total.value).toBe(120)

    page.value = 2
    await vi.runAllTimersAsync()
    expect(api.get).toHaveBeenLastCalledWith('/kelas', {
      params: { page: 2, per_page: 50, search: undefined },
    })

    // A new search starts again at page 1
    search.value = 'yoga'
    await vi.runAllTimersAsync()
    expect(page.value).toBe(1)
    expect(api.get).toHaveBeenLastCalledWith('/kelas', {
      params: { page: 1, per_page: 50, search: 'yoga' },
    })
    vi.useRealTimers()
  })

  it('keeps the search and page in the URL and reads them back', async () => {
    vi.mocked(api.get).mockResolvedValue({
      data: { data: [], meta: { page: 1, per_page: 50, total: 120, last_page: 3 } },
    })
    const page = defineComponent({
      setup: () => ({ list: useList((q) => kelas.list(q)) }),
      render: () => h('div'),
    })
    const router = createRouter({
      history: createMemoryHistory(),
      routes: [{ path: '/kelas', name: 'kelas', component: page }],
    })
    await router.push('/kelas?cari=yoga&hal=2')
    const { vm } = mount(page, { global: { plugins: [router] } })
    await flushPromises()
    expect(api.get).toHaveBeenLastCalledWith('/kelas', {
      params: { page: 2, per_page: 50, search: 'yoga' },
    })

    vm.list.page.value = 3
    await flushPromises()
    expect(router.currentRoute.value.fullPath).toBe('/kelas?cari=yoga&hal=3')

    // The menu link opens the full list again
    await router.push('/kelas')
    await flushPromises()
    expect(vm.list.search.value).toBe('')
    expect(vm.list.page.value).toBe(1)
  })

  it('grows an append list with more() until the last page', async () => {
    vi.mocked(api.get)
      .mockResolvedValueOnce({
        data: { data: [{ x: 1 }], meta: { page: 1, per_page: 1, total: 2, last_page: 2 } },
      })
      .mockResolvedValueOnce({
        data: { data: [{ x: 2 }], meta: { page: 2, per_page: 1, total: 2, last_page: 2 } },
      })
    const list = withSetup(() => useList(me.presensi, { append: true }))
    expect(api.get).not.toHaveBeenCalled()

    await list.more()
    expect(list.hasMore.value).toBe(true)
    await list.more()
    expect(list.items.value).toHaveLength(2)
    expect(list.hasMore.value).toBe(false)
    expect(api.get).toHaveBeenLastCalledWith('/me/presensi', {
      params: { page: 2, per_page: 50, search: undefined },
    })

    await list.more()
    expect(api.get).toHaveBeenCalledTimes(2)
  })
})

describe('useDelete', () => {
  it('opens the dialog for an item, deletes it and reloads', async () => {
    vi.mocked(api.delete).mockResolvedValue({ data: { message: 'ok', data: null } })
    const reload = vi.fn()
    const { dialog, target, ask, confirm } = withSetup(() =>
      useDelete((row: Row) => kelas.remove(row.id_kelas), reload),
    )

    ask({ id_kelas: 1, nama_kelas: 'Yoga' })
    expect(target.value).toEqual({ id_kelas: 1, nama_kelas: 'Yoga' })
    expect(dialog.value).toBe(true)

    await confirm()
    expect(api.delete).toHaveBeenCalledWith('/kelas/1')
    expect(reload).toHaveBeenCalled()
    expect(dialog.value).toBe(false)
  })
})
