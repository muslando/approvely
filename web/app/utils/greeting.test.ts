import { describe, expect, it } from 'vitest'
import { greeting } from './greeting'

const at = (hhmm: string) => new Date(`2026-11-26T${hhmm}:00+03:00`)

describe('greeting', () => {
  it('follows the Istanbul hour', () => {
    expect(greeting(at('04:59'))).toBe('İyi akşamlar')
    expect(greeting(at('05:00'))).toBe('Günaydın')
    expect(greeting(at('11:59'))).toBe('Günaydın')
    expect(greeting(at('12:00'))).toBe('İyi günler')
    expect(greeting(at('18:00'))).toBe('İyi akşamlar')
  })
})
