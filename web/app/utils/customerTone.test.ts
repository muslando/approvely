import { describe, expect, it } from 'vitest'
import { CUSTOMER_TONES, customerTone } from './customerTone'

describe('customerTone', () => {
  it('is stable for a name and comes from the palette', () => {
    expect(customerTone('Delta Otel')).toBe(customerTone('Delta Otel'))
    expect(CUSTOMER_TONES).toContain(customerTone('Delta Otel'))
  })

  it('spreads different names over the palette', () => {
    const names = ['Akdeniz Gıda', 'Delta Otel', 'Mavi Tekstil', 'Kuzey Kafe', 'Ege Yapı', 'Lara Spa']
    expect(new Set(names.map(customerTone)).size).toBeGreaterThan(1)
  })
})
