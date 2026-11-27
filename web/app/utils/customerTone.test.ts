import { describe, expect, it } from 'vitest'
import { customerGradient, customerHue } from './customerTone'

describe('customerGradient', () => {
  it('is stable for an id', () => {
    expect(customerGradient(7)).toBe(customerGradient(7))
  })

  it('gives every customer a clearly different hue', () => {
    const hues = Array.from({ length: 12 }, (_, i) => customerHue(i + 1))
    for (const [i, a] of hues.entries()) {
      for (const b of hues.slice(i + 1)) {
        const d = Math.abs(a - b)
        expect(Math.min(d, 360 - d)).toBeGreaterThanOrEqual(10)
      }
    }
  })
})
