import { describe, it, expect, beforeEach } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useAuthStore } from '@/stores/auth'

const save = (user: string | null, role: string | null, token: string | null = 't') => {
  for (const [key, value] of Object.entries({ user, role, token })) {
    if (value !== null) localStorage.setItem(key, value)
  }
}

describe('auth store', () => {
  beforeEach(() => {
    localStorage.clear()
    setActivePinia(createPinia())
  })

  it('restores the saved session', () => {
    save('{"id":7,"name":"Budi","email":""}', 'member')
    const auth = useAuthStore()
    auth.init()
    expect(auth.isLoggedIn).toBe(true)
    expect(auth.role).toBe('member')
    expect(auth.user?.name).toBe('Budi')
  })

  it.each([
    ['broken JSON', '{"id":7,', 'member'],
    ['no user', null, 'member'],
    ['a null user', 'null', 'member'],
    ['an unknown role', '{"id":7,"name":"Budi","email":""}', 'superadmin'],
    ['no role', '{"id":7,"name":"Budi","email":""}', null],
  ])('signs out when the saved session has %s', (_, user, role) => {
    save(user, role)
    const auth = useAuthStore()
    auth.init()
    expect(auth.isLoggedIn).toBe(false)
    expect(localStorage.getItem('token')).toBeNull()
  })
})
