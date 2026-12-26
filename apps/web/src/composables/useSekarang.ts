import { onScopeDispose, ref } from 'vue'
import { isoDate } from '@/lib/format'
import { jamSekarang } from '@/lib/today'

const baca = () => `${isoDate(new Date())} ${jamSekarang()}`

/**
 * The clock as "2026-12-26 14:05", kept current while the screen is open,
 * to compare with the API's times.
 */
export function useSekarang() {
  const sekarang = ref(baca())
  const timer = setInterval(() => (sekarang.value = baca()), 15_000)
  onScopeDispose(() => clearInterval(timer))
  return sekarang
}
