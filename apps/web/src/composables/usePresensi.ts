import { ref, onMounted } from 'vue'
import { useToast } from 'vue-toastification'
import api from '@/lib/axios'

export function usePresensi(endpoint: string) {
  const toast = useToast()
  const bookings = ref<any[]>([])
  const loading = ref(true)
  const processingId = ref<number | null>(null)


  async function load() {
    loading.value = true
    try {
      const res = await api.get(`/${endpoint}`)
      bookings.value = res.data.data
    } catch {
      toast.error('Gagal memuat data.', { timeout: 2000 })
    } finally {
      loading.value = false
    }
  }

  async function markPresent(id: number, idKey: string, action: () => Promise<Record<string, unknown> | void>) {
    processingId.value = id
    try {
      const changes = await action()
      const item = bookings.value.find((b) => b[idKey] === id)
      if (item) Object.assign(item, { status: 1 }, changes ?? {})
      toast.success('Presensi berhasil!', { timeout: 2000 })
    } catch (e: any) {
      toast.error(e?.response?.data?.message ?? 'Gagal mencatat presensi.', { timeout: 3000 })
    } finally {
      processingId.value = null
    }
  }

  async function run(id: number, action: () => Promise<void>, failMessage: string) {
    processingId.value = id
    try {
      await action()
    } catch (e: any) {
      toast.error(e?.response?.data?.message ?? failMessage, { timeout: 3000 })
    } finally {
      processingId.value = null
    }
  }

  onMounted(load)

  return { bookings, loading, processingId, load, markPresent, run }
}
