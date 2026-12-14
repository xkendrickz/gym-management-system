import { computed, onMounted, ref, shallowRef, watch, type Ref } from 'vue'
import { useToast } from 'vue-toastification'
import type { Page, Query } from '@/api/client'
import { apiError } from '@/lib/apiError'

export interface ListOptions {
  perPage?: number
  /** Grow the list with more() ("Muat lagi") instead of turning pages */
  append?: boolean
}

/**
 * A paginated list from the API (NFR-PRF-01): one page at a time with
 * ?page, ?per_page and ?search, and meta { page, total, last_page }.
 * Tables turn pages with `page`; app screens grow the list with more().
 */
export function useList<T>(
  fetchPage: (query: Query) => Promise<Page<T>>,
  { perPage = 50, append = false }: ListOptions = {},
) {
  const toast = useToast()
  const items = shallowRef<T[]>([]) as Ref<T[]>
  const search = ref('')
  const page = ref(append ? 0 : 1)
  const lastPage = ref(1)
  const total = ref(0)
  // Tables load as soon as they mount
  const loading = ref(!append)

  async function load(at = page.value) {
    loading.value = true
    try {
      const { items: rows, meta } = await fetchPage({
        page: at,
        per_page: perPage,
        search: search.value || undefined,
      })
      items.value = append && at > 1 ? [...items.value, ...rows] : rows
      lastPage.value = meta.last_page
      total.value = meta.total
      if (append) page.value = at
    } catch (e) {
      toast.error(apiError(e)?.message ?? 'Gagal memuat data.', { timeout: 3000 })
    } finally {
      loading.value = false
    }
  }

  const hasMore = computed(() => page.value < lastPage.value)

  /** Load the next page onto the list (append lists) */
  function more() {
    if (loading.value || (page.value > 0 && !hasMore.value)) return
    return load(page.value + 1)
  }

  if (!append) {
    // Wait for typing to pause before asking the API, and start again at page 1
    let timer: ReturnType<typeof setTimeout> | undefined
    watch(search, () => {
      clearTimeout(timer)
      timer = setTimeout(() => {
        if (page.value === 1) load()
        else page.value = 1
      }, 300)
    })
    watch(page, () => load())
    onMounted(() => load())
  }

  return { items, search, page, lastPage, total, loading, hasMore, load, more }
}

/**
 * The confirm-then-delete dialog of a list. `remove` calls the API;
 * `done` runs after a delete, usually the list's load.
 */
export function useDelete<T>(remove: (item: T) => Promise<unknown>, done: () => unknown) {
  const toast = useToast()
  const dialog = ref(false)
  const busy = ref(false)
  const target = shallowRef<T | null>(null)

  function ask(item: T) {
    target.value = item
    dialog.value = true
  }

  async function confirm() {
    if (!target.value) return
    busy.value = true
    try {
      await remove(target.value)
      toast.success('Berhasil Hapus Data!', { timeout: 2000 })
      dialog.value = false
      await done()
    } catch (e) {
      toast.error(apiError(e)?.message ?? 'Gagal menghapus data.', { timeout: 3000 })
    } finally {
      busy.value = false
    }
  }

  return { dialog, busy, target, ask, confirm }
}
