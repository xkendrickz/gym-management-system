import { ref, reactive } from 'vue'
import { useRouter } from 'vue-router'
import { useToast } from 'vue-toastification'
import api from '@/lib/axios'
import { apiError } from '@/lib/apiError'
import type { Envelope } from '@/api/types'

export function useForm<T extends object>(initialForm: T) {
  const toast = useToast()
  const router = useRouter()
  const loading = ref(false)
  const fetchLoading = ref(false)
  const form = reactive<T>({ ...initialForm })
  const errors = reactive<Record<string, string[]>>({})

  function clearErrors() {
    Object.keys(errors).forEach((k) => delete errors[k])
  }

  function resetForm() {
    Object.assign(form, initialForm)
    clearErrors()
  }

  async function fetchData<D>(endpoint: string, mapFn: (data: D) => Partial<T>) {
    fetchLoading.value = true
    try {
      const res = await api.get<Envelope<D>>(endpoint)
      Object.assign(form, mapFn(res.data.data))
    } catch {
      toast.error('Gagal memuat data.', { timeout: 2000 })
    } finally {
      fetchLoading.value = false
    }
  }

  async function submit(
    method: 'post' | 'put',
    endpoint: string,
    successMessage: string,
    redirectName?: string,
  ) {
    loading.value = true
    clearErrors()
    try {
      await api[method](endpoint, form)
      toast.success(successMessage, { timeout: 2000 })
      if (redirectName) router.push({ name: redirectName })
      else resetForm()
    } catch (e) {
      const body = apiError(e)
      if (body?.errors) {
        Object.assign(errors, body.errors)
      } else {
        // Business-rule refusals (400/409) carry a message worth showing
        toast.error(body?.message ?? 'Gagal menyimpan data.', { timeout: 3000 })
      }
    } finally {
      loading.value = false
    }
  }

  return { form, errors, loading, fetchLoading, submit, fetchData, resetForm }
}
