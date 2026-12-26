import type { Router } from 'vue-router'

/**
 * Leave a form for its list. Goes back when the page before this one is the
 * list, or one of `lain`, so its search and page number are kept; otherwise
 * opens the list.
 */
export function kembaliKe(router: Router, name: string, ...lain: string[]) {
  const back: unknown = window.history.state?.back
  const asal = typeof back === 'string' ? String(router.resolve(back).name) : ''
  if ([name, ...lain].includes(asal)) router.back()
  else router.push({ name })
}
