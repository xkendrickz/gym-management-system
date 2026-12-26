import { ref, reactive } from 'vue'
import { useRouter } from 'vue-router'
import { useToast } from 'vue-toastification'
import { apiError } from '@/lib/apiError'
import { kembaliKe } from '@/lib/kembali'

/** A create or edit form: its fields, field errors from a 422, and saving. */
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

  /** Fill the form from a record, e.g. pegawai.get(id) */
  async function fetchData<D>(read: () => Promise<D>, mapFn: (data: D) => Partial<T>) {
    fetchLoading.value = true
    try {
      Object.assign(form, mapFn(await read()))
    } catch {
      toast.error('Gagal memuat data.', { timeout: 2000 })
    } finally {
      fetchLoading.value = false
    }
  }

  /**
   * Save with an API call, e.g. () => pegawai.create(form), then go to a page
   * by name, or run a function that goes there
   */
  async function submit(
    save: () => Promise<unknown>,
    successMessage: string,
    redirect?: string | (() => unknown),
  ) {
    loading.value = true
    clearErrors()
    try {
      await save()
      toast.success(successMessage, { timeout: 2000 })
      if (typeof redirect === 'function') redirect()
      else if (redirect) kembaliKe(router, redirect)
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
