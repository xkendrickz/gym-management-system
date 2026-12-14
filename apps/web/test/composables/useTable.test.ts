import { describe, it, expect, vi, beforeEach } from 'vitest'
import { defineComponent, h } from 'vue'
import { mount } from '@vue/test-utils'
import { useTable } from '@/composables/useTable'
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

describe('useTable', () => {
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
    const { items, loading } = withSetup(() => useTable('/kelas'))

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
    const { search, page, lastPage, total } = withSetup(() => useTable<Row>('/kelas'))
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

  it('sets toDelete and opens dialog on confirmDelete', async () => {
    const { deleteDialog, toDelete, confirmDelete } = withSetup(() => useTable<Row>('/kelas'))

    await new Promise((r) => setTimeout(r, 0))

    const item = { id_kelas: 1, nama_kelas: 'Yoga' }
    confirmDelete(item)

    expect(toDelete.value).toEqual(item)
    expect(deleteDialog.value).toBe(true)
  })

  it('reloads the page after delete', async () => {
    vi.mocked(api.delete).mockResolvedValue({})

    const { items, deleteDialog, confirmDelete, deleteItem } = withSetup(() =>
      useTable<Row>('/kelas'),
    )

    await new Promise((r) => setTimeout(r, 0))

    confirmDelete({ id_kelas: 1, nama_kelas: 'Yoga' })
    vi.mocked(api.get).mockResolvedValue({ data: { data: [{ id_kelas: 2, nama_kelas: 'Zumba' }] } })
    await deleteItem('id_kelas')

    expect(api.delete).toHaveBeenCalledWith('/kelas/1')
    expect(items.value).toHaveLength(1)
    expect(items.value[0]?.nama_kelas).toBe('Zumba')
    expect(deleteDialog.value).toBe(false)
  })
})
