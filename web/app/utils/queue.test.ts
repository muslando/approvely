import { describe, expect, it } from 'vitest'
import { isMyTurn } from './queue'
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
})
