import { onMounted, ref, type Ref } from 'vue'
import { useToast } from 'vue-toastification'
import { apiError } from '@/lib/apiError'

/** Data a screen loads when it opens, with a reload for after changes. */
export function useResource<T>(fetch: () => Promise<T>, initial: T) {
  const toast = useToast()
  const data = ref(initial) as Ref<T>
  const loading = ref(true)

  async function load() {
    loading.value = true
    try {
      data.value = await fetch()
    } catch (e) {
      toast.error(apiError(e)?.message ?? 'Gagal memuat data.', { timeout: 3000 })
    } finally {
      loading.value = false
    }
  }

  onMounted(load)

  return { data, loading, load }
}

/**
 * Runs one change at a time. `busy` holds the key of the running action so
 * its button can spin; the API's message is shown on success or failure.
 */
export function useAction() {
  const toast = useToast()
  const busy = ref<string | number | null>(null)

  async function act(
    key: string | number,
    action: () => Promise<string | void>,
    failMessage: string,
  ): Promise<boolean> {
    busy.value = key
    try {
      const message = await action()
      if (message) toast.success(message, { timeout: 2000 })
      return true
    } catch (e) {
      toast.error(apiError(e)?.message ?? failMessage, { timeout: 3500 })
      return false
    } finally {
      busy.value = null
    }
  }

  return { busy, act }
}
