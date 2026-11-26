import { describe, expect, it } from 'vitest'
import { istanbulDate, monthGrid } from './calendar'

describe('monthGrid', () => {
  it('returns six Monday-first weeks', () => {
    const grid = monthGrid(2026, 10, '2026-11-26')
    expect(grid).toHaveLength(42)
    expect(grid[0]).toEqual({ date: '2026-10-26', inMonth: false, isToday: false })
    expect(grid[6]!.date).toBe('2026-11-01')
    expect(grid[6]!.inMonth).toBe(true)
    expect(grid.find(c => c.isToday)?.date).toBe('2026-11-26')
    expect(grid[41]!.date).toBe('2026-12-06')
  })

  it('handles a month starting on Monday', () => {
    expect(monthGrid(2027, 1, '2027-02-10')[0]!.date).toBe('2027-02-01')
  })
})

describe('istanbulDate', () => {
  it('uses the Istanbul calendar day', () => {
    expect(istanbulDate(new Date('2026-11-29T21:30:00Z'))).toBe('2026-11-30')
  })
})
