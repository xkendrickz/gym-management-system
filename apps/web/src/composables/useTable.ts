import { ref, shallowRef, watch, onMounted } from 'vue'
import { useToast } from 'vue-toastification'
import api from '@/lib/axios'
import { apiError } from '@/lib/apiError'
import type { Envelope, PageMeta } from '@/api/types'

/**
 * A paginated list from the API (NFR-PRF-01). The API filters by ?search=
 * and returns one page with meta { page, per_page, total, last_page }.
 */
export function useTable<T extends object>(endpoint: string, perPage = 50) {
  const toast = useToast()

  const items = shallowRef<T[]>([])
  const search = ref('')
  const page = ref(1)
  const lastPage = ref(1)
  const total = ref(0)
  const loading = ref(true)

  const deleteDialog = ref(false)
  const deleteLoading = ref(false)

  const toDelete = shallowRef<T | null>(null)

  async function load() {
    loading.value = true

    try {
      const res = await api.get<Envelope<T[], PageMeta>>(endpoint, {
        params: { page: page.value, per_page: perPage, search: search.value || undefined },
      })

      items.value = res.data.data
      lastPage.value = res.data.meta?.last_page ?? 1
      total.value = res.data.meta?.total ?? items.value.length
    } catch {
      toast.error('Gagal memuat data.', {
        timeout: 2000,
      })
    } finally {
      loading.value = false
    }
  }

  // Wait for typing to pause before asking the API, and start again at page 1
  let timer: ReturnType<typeof setTimeout> | undefined
  watch(search, () => {
    clearTimeout(timer)
    timer = setTimeout(() => {
      if (page.value === 1) load()
      else page.value = 1
    }, 300)
  })
  watch(page, load)

  function confirmDelete(item: T) {
    toDelete.value = item
    deleteDialog.value = true
  }

  async function deleteItem(idKey: keyof T, deleteEndpoint?: string) {
    if (!toDelete.value) return

    deleteLoading.value = true

    try {
      const id = toDelete.value[idKey]

      await api.delete(`${deleteEndpoint ?? endpoint}/${id}`)

      toast.success('Berhasil Hapus Data!', {
        timeout: 2000,
      })

      deleteDialog.value = false
      await load()
    } catch (e) {
      toast.error(apiError(e)?.message ?? 'Gagal menghapus data.', {
        timeout: 3000,
      })
    } finally {
      deleteLoading.value = false
    }
  }

  onMounted(load)

  return {
    items,
    // The page as the API returned it; kept under this name for the pages
    filtered: items,
    search,
    page,
    lastPage,
    total,
    loading,

    deleteDialog,
    deleteLoading,
    toDelete,

    load,
    confirmDelete,
    deleteItem,
  }
}
