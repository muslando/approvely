import type { Content, Status } from '~/types/api'

const MY_TURN: Status[] = ['draft', 'revision_requested', 'approved']

/** The next step is the assigned AM's (same rule as the API's turn=mine). */
export function isMyTurn(c: Content, userId: number): boolean {
  return c.assignee?.id === userId && MY_TURN.includes(c.status)
}

const byDue = (a: Content, b: Content) => a.due_date.localeCompare(b.due_date) || a.id - b.id

export function splitQueue(items: Content[], userId: number): { mine: Content[], waiting: Content[] } {
  return {
    mine: items.filter(c => isMyTurn(c, userId)).sort(byDue),
    waiting: items.filter(c => c.assignee?.id === userId && c.status === 'in_review').sort(byDue),
  }
}

/** One row in the approval queue column (already formatted for display). */
export interface QueueRow { id: number, title: string, date: string, late: boolean, dot: string, sub: string }
export interface QueueGroup { label: string, rows: QueueRow[] }
