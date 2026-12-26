import { inject, shallowRef, watch } from 'vue'
import { routeLocationKey } from 'vue-router'
import { member } from '@/api'
import type { Data } from '@/api/types'

export type MemberDetail = Data<'member.show'>

/**
 * The member a transaction form is for, with their balance and packages.
 * ?member=<id> fills the form in, so a link from the member's page or an
 * expiry list needs no second search.
 */
export function useMemberTerpilih(form: { id_member: number | null }) {
  const route = inject(routeLocationKey, null)
  const terpilih = shallowRef<MemberDetail | null>(null)
  const idUrl = () => Number(route?.query.member) || null

  // Without an answer the summary stays away; submitting reports the error
  const ambil = (id: number) => member.get(id).catch(() => null)

  watch(
    idUrl,
    async (id) => {
      form.id_member = null
      if (!id) return
      const m = await ambil(id)
      if (!m || idUrl() !== id || form.id_member) return
      terpilih.value = m
      form.id_member = id
    },
    { immediate: true },
  )

  watch(
    () => form.id_member,
    async (id) => {
      if (id === terpilih.value?.id_member) return
      terpilih.value = null
      if (!id) return
      const m = await ambil(id)
      if (form.id_member === id) terpilih.value = m
    },
  )

  return { terpilih, dariUrl: () => idUrl() !== null }
}
