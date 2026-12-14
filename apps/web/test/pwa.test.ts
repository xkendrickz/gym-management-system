import { describe, expect, it } from 'vitest'
import config from '../vite.config.ts?raw'

const icons = Object.keys(import.meta.glob('../public/icons/*.png'))

describe('installable app', () => {
  it('NFR-PLT-01 has a standalone web manifest with phone icons', () => {
    expect(config).toContain('VitePWA(')
    expect(config).toMatch(/display:\s*'standalone'/)
    for (const icon of ['icon-192.png', 'icon-512.png', 'maskable-512.png']) {
      expect(config).toContain(`/icons/${icon}`)
      expect(icons).toContain(`../public/icons/${icon}`)
    }
  })

  it('NFR-SEC-07 caches only the app shell, never API answers', () => {
    expect(config).not.toContain('runtimeCaching')
    const globs = config.match(/globPatterns:\s*\[([^\]]*)\]/)?.[1] ?? ''
    expect(globs).not.toMatch(/json/)
  })
})
