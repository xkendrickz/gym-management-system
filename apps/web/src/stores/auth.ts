import { defineStore } from 'pinia'

/** Staff roles use the portal; members and instructors use the app screens. */
export type Role = 'admin' | 'mo' | 'kasir' | 'member' | 'instruktur'

export const STAFF_ROLES: readonly Role[] = ['admin', 'mo', 'kasir']

/** The signed-in account. `id` is id_member / id_instruktur / id_pegawai. */
export interface AuthUser {
  id?: number
  name: string
  email: string
}

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null as null | AuthUser,
    token: null as null | string,
    role: null as null | Role,
  }),

  actions: {
    login(
      userData: AuthUser,
      token: string,
      role: Role,
    ) {
      this.user = userData
      this.token = token
      this.role = role
      localStorage.setItem('token', token)
      localStorage.setItem('role', role)
      localStorage.setItem('user', JSON.stringify(userData))
    },

    logout() {
      this.user = null
      this.token = null
      this.role = null
      localStorage.removeItem('token')
      localStorage.removeItem('role')
      localStorage.removeItem('user')
    },

    init() {
      const token = localStorage.getItem('token')
      const role = localStorage.getItem('role') as Role | null
      const user = localStorage.getItem('user')
      if (token) this.token = token
      if (role) this.role = role
      if (user) this.user = JSON.parse(user)
    },
  },

  getters: {
    isLoggedIn: (state) => !!state.token,
    isAdmin: (state) => state.role === 'admin',
    isKasir: (state) => state.role === 'kasir',
    isMO: (state) => state.role === 'mo',
    isStaff: (state) => state.role !== null && STAFF_ROLES.includes(state.role),
  },
})
