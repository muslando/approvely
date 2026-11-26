import { describe, expect, it } from 'vitest'
import { groupByDay } from './feed'
import { transition } from './testing'

describe('groupByDay', () => {
  const now = new Date('2026-11-26T10:00:00+03:00')

  it('labels today, yesterday and older days in Turkish', () => {
    const groups = groupByDay([
      transition(1, '2026-11-26T09:00:00+03:00'),
      transition(2, '2026-11-26T08:00:00+03:00'),
      transition(3, '2026-11-25T17:00:00+03:00'),
      transition(4, '2026-11-20T12:00:00+03:00'),
    ], now)
    expect(groups.map(g => [g.label, g.items.map(i => i.id)])).toEqual([
      ['Bugün', [1, 2]],
      ['Dün', [3]],
      ['20 Kasım', [4]],
    ])
  })

  it('groups by the Istanbul day, not UTC', () => {
    const groups = groupByDay([transition(1, '2026-11-25T20:30:00Z')], now) // 23:30 Istanbul
    expect(groups[0]!.label).toBe('Dün')
  })
})
