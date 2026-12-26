import { onScopeDispose, ref } from 'vue'
import { notifikasi } from '@/api'

// Shared by the bell and the notices page
const belumDibaca = ref(0)

/**
 * How many notices the member or instructor has not read (FR-NOT-01),
 * counted again when they come back to the app.
 */
export function useNotifikasi() {
  async function hitung() {
    try {
      belumDibaca.value = (await notifikasi.list({ per_page: 1 })).meta.belum_dibaca ?? 0
    } catch {
      // The bell keeps its last count; the page itself reports errors
    }
  }

  async function tandaiDibaca() {
    await notifikasi.baca()
    belumDibaca.value = 0
  }

  const kembali = () => document.visibilityState === 'visible' && hitung()
  document.addEventListener('visibilitychange', kembali)
  onScopeDispose(() => document.removeEventListener('visibilitychange', kembali))

  return { belumDibaca, hitung, tandaiDibaca }
}
