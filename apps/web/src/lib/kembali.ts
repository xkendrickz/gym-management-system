import type { Router } from 'vue-router'

/**
 * Leave a form for its list. Goes back when the list is the page before this
 * one, so its search and page number are kept; otherwise opens the list.
 */
export function kembaliKe(router: Router, name: string) {
  const back: unknown = window.history.state?.back
  if (typeof back === 'string' && router.resolve(back).name === name) router.back()
  else router.push({ name })
}
