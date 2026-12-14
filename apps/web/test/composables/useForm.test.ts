import { describe, it, expect, vi } from 'vitest'
import { useForm } from '@/composables/useForm'
import api from '@/lib/axios'
import { kelas } from '@/api'

vi.mock('@/lib/axios')
vi.mock('vue-router', () => ({
  useRouter: () => ({ push: vi.fn() }),
}))
vi.mock('vue-toastification', () => ({
  useToast: () => ({ error: vi.fn(), success: vi.fn() }),
}))

describe('useForm', () => {
  it('initializes form with given values', () => {
    const { form } = useForm({ nama_kelas: '', tarif: '' })
    expect(form.nama_kelas).toBe('')
    expect(form.tarif).toBe('')
  })

  it('submits the form through the API module', async () => {
    vi.mocked(api.post).mockResolvedValue({ data: { message: 'ok', data: null } })
    const { form, submit } = useForm({ nama_kelas: '', tarif: '' })

    form.nama_kelas = 'Yoga'
    form.tarif = '50000'

    await submit(() => kelas.create(form), 'Berhasil!', 'admin.kelas.index')

    expect(api.post).toHaveBeenCalledWith('/kelas', {
      nama_kelas: 'Yoga',
      tarif: '50000',
    })
  })

  it('stores validation errors on 422 response', async () => {
    vi.mocked(api.post).mockRejectedValue({
      response: {
        data: {
          errors: { nama_kelas: ['Nama kelas wajib diisi.'] },
        },
      },
    })

    const { form, errors, submit } = useForm({ nama_kelas: '', tarif: '' })
    await submit(() => kelas.create(form), 'Berhasil!')

    expect(errors.nama_kelas).toEqual(['Nama kelas wajib diisi.'])
  })

  it('resets form after successful submit without redirect', async () => {
    vi.mocked(api.post).mockResolvedValue({ data: { message: 'ok', data: null } })
    const { form, submit } = useForm({ nama_kelas: '', tarif: '' })

    form.nama_kelas = 'Yoga'
    await submit(() => kelas.create(form), 'Berhasil!')

    expect(form.nama_kelas).toBe('')
  })
})
