import { describe, it, expect, beforeEach } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'
import router from '@/router'
import { useAuthStore } from '@/stores/auth'

describe('router', () => {
  beforeEach(async () => {
    localStorage.clear()
    setActivePinia(createPinia())
    await router.push('/')
  })

  // Every route name a page links to must exist, or Vue Router throws.
  it.each([
    'mo.jadwalUmum.index', 'mo.jadwalUmum.create', 'mo.jadwalUmum.edit',
    'mo.jadwalHarian.index', 'mo.jadwalHarian.edit', 'mo.izin.index',
    'mo.laporan.pendapatan', 'mo.laporan.kinerja',
    'admin.pegawai.index', 'kasir.depositreguler',
  ])('defines %s', (name) => {
    expect(router.hasRoute(name)).toBe(true)
  })

  it('lets MO into MO pages and keeps them out of admin pages', async () => {
    useAuthStore().login({ name: 'MO', email: '' }, 'token', 'mo')

    await router.push({ name: 'mo.jadwalUmum.index' })
    expect(router.currentRoute.value.name).toBe('mo.jadwalUmum.index')

    await router.push({ name: 'admin.pegawai.index' })
    expect(router.currentRoute.value.name).toBe('login')
  })

  it('keeps admin out of MO pages', async () => {
    useAuthStore().login({ name: 'Admin', email: '' }, 'token', 'admin')

    await router.push({ name: 'mo.izin.index' })
    expect(router.currentRoute.value.name).toBe('login')
  })
})
