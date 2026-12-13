import { ref, onMounted } from 'vue'
import { useToast } from 'vue-toastification'
import api from '@/lib/axios'
import { apiError } from '@/lib/apiError'
import type { Envelope } from '@/api/types'

export function usePresensi<T extends { status: number }>(endpoint: string) {
  const toast = useToast()
  const bookings = ref<T[]>([])
  const loading = ref(true)
  const processingId = ref<number | null>(null)


  async function load() {
    loading.value = true
    try {
      const res = await api.get<Envelope<T[]>>(`/${endpoint}`)
      bookings.value = res.data.data
    } catch {
      toast.error('Gagal memuat data.', { timeout: 2000 })
    } finally {
      loading.value = false
    }
  }

  async function markPresent(id: number, idKey: keyof T, action: () => Promise<Partial<T> | void>) {
    processingId.value = id
    try {
      const changes = await action()
      const item = bookings.value.find((b) => (b as T)[idKey] === id) as T | undefined
      if (item) Object.assign(item, { status: 1 }, changes ?? {})
      toast.success('Presensi berhasil!', { timeout: 2000 })
    } catch (e) {
      toast.error(apiError(e)?.message ?? 'Gagal mencatat presensi.', { timeout: 3000 })
    } finally {
      processingId.value = null
    }
  }

  async function run(id: number, action: () => Promise<void>, failMessage: string) {
    processingId.value = id
    try {
      await action()
    } catch (e) {
      toast.error(apiError(e)?.message ?? failMessage, { timeout: 3000 })
    } finally {
      processingId.value = null
    }
  }

  onMounted(load)

  return { bookings, loading, processingId, load, markPresent, run }
}
