import { describe, it, expect } from 'vitest'
import { memberCardHtml } from '@/lib/memberCard'

describe('memberCardHtml', () => {
  it('FR-MEM-03 prints the member id, name, address and phone', () => {
    const html = memberCardHtml({
      member_id: '26.12.001',
      nama_member: 'Siti Rahma',
      alamat: 'Jl. Mawar 1',
      telepon: '081234567890',
    })
    expect(html).toContain('26.12.001')
    expect(html).toContain('Siti Rahma')
    expect(html).toContain('Jl. Mawar 1')
    expect(html).toContain('081234567890')
  })

  it('FR-MEM-03 escapes values and shows a dash for missing ones', () => {
    const html = memberCardHtml({
      member_id: 'M1',
      nama_member: '<script>x</script>',
      alamat: null,
    })
    expect(html).not.toContain('<script>x</script>')
    expect(html).toContain('&lt;script&gt;')
    expect(html).toContain('—')
  })
})
