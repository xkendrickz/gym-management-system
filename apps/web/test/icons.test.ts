import { describe, expect, it } from 'vitest'
import { paths } from '@/plugins/icons'

const sources = import.meta.glob<string>(['../src/**/*.{vue,ts}', '!../src/plugins/icons.ts'], {
  query: '?raw',
  import: 'default',
  eager: true,
})

describe('icons', () => {
  it('has an SVG path for every mdi- icon the app names', () => {
    const used = new Set(
      Object.values(sources).flatMap((src) => src.match(/mdi-[a-z0-9-]+/g) ?? []),
    )
    const missing = [...used].filter((name) => !(name in paths))
    expect(missing).toEqual([])
  })
})
