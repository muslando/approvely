import { describe, expect, it } from 'vitest'
import { isMyTurn, splitQueue } from './queue'
import { content } from './testing'

describe('queue', () => {
  it('is my turn only for my draft, revision and approved items', () => {
    expect(isMyTurn(content({ id: 1, status: 'draft' }), 1)).toBe(true)
    expect(isMyTurn(content({ id: 2, status: 'revision_requested' }), 1)).toBe(true)
    expect(isMyTurn(content({ id: 3, status: 'approved' }), 1)).toBe(true)
    expect(isMyTurn(content({ id: 4, status: 'in_review' }), 1)).toBe(false)
    expect(isMyTurn(content({ id: 5, status: 'published' }), 1)).toBe(false)
    expect(isMyTurn(content({ id: 6, status: 'draft', assignee: { id: 2, name: 'Can' } }), 1)).toBe(false)
  })

  it('splits into my turn and waiting on the client, sorted by due date', () => {
    const items = [
      content({ id: 1, status: 'draft', due_date: '2026-12-05' }),
      content({ id: 2, status: 'in_review', due_date: '2026-12-03' }),
      content({ id: 3, status: 'revision_requested', due_date: '2026-11-25' }),
      content({ id: 4, status: 'in_review', due_date: '2026-11-30' }),
      content({ id: 5, status: 'draft', assignee: { id: 9, name: 'Can' } }),
    ]
    const { mine, waiting } = splitQueue(items, 1)
    expect(mine.map(c => c.id)).toEqual([3, 1])
    expect(waiting.map(c => c.id)).toEqual([4, 2])
  })
})
