import { describe, it, expect, vi } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { VAutocomplete } from 'vuetify/components'
import MemberPicker from '@/components/MemberPicker.vue'
import api from '@/lib/axios'

vi.mock('@/lib/axios')

const rows = [
  { id_member: 1, member_id: '26.12.1', nama_member: 'Budi' },
  { id_member: 2, member_id: '26.12.2', nama_member: 'Citra' },
]

describe('MemberPicker', () => {
  it('keeps the name of the picked member when the list reloads without them', async () => {
    vi.useFakeTimers()
    const answer = (data: unknown[]) => ({
      data: { message: 'ok', data, meta: { page: 1, per_page: 20, total: 2, last_page: 1 } },
    })
    vi.mocked(api.get).mockResolvedValue(answer(rows))
    const wrapper = mount(MemberPicker, { props: { modelValue: null } })
    await flushPromises()
    const field = wrapper.findComponent(VAutocomplete)

    // Picking puts the label in the search; that must not search for it
    field.vm.$emit('update:search', '26.12.1 · Budi')
    await wrapper.setProps({ modelValue: 1 })
    await vi.runAllTimersAsync()
    expect(api.get).toHaveBeenCalledTimes(1)

    // Leaving the field clears the search and loads the newest members
    vi.mocked(api.get).mockResolvedValue(answer(rows.slice(1)))
    field.vm.$emit('update:search', '')
    await vi.runAllTimersAsync()
    expect(api.get).toHaveBeenCalledTimes(2)
    expect(wrapper.text()).toContain('26.12.1 · Budi')
    vi.useRealTimers()
  })
})
