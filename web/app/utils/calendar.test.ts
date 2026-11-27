import { describe, expect, it } from 'vitest'
import { addDays, agendaDay, istanbulDate, monthGrid, shiftMonth } from './calendar'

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

describe('shiftMonth / addDays', () => {
  it('moves across year boundaries', () => {
    expect(shiftMonth('2026-12', 1)).toBe('2027-01')
    expect(shiftMonth('2026-01', -1)).toBe('2025-12')
  })

  it('adds calendar days', () => {
    expect(addDays('2026-11-30', 7)).toBe('2026-12-07')
    expect(addDays('2026-03-02', -7)).toBe('2026-02-23')
  })
})

describe('agendaDay', () => {
  it('uses today when no day is picked and today is in the shown month', () => {
    expect(agendaDay(null, '2026-11-27', '2026-11')).toBe('2026-11-27')
  })
  it('falls back to the first of the month when today is elsewhere', () => {
    expect(agendaDay(null, '2026-11-27', '2026-12')).toBe('2026-12-01')
  })
  it('keeps the picked day', () => {
    expect(agendaDay('2026-12-05', '2026-11-27', '2026-12')).toBe('2026-12-05')
  })
})
