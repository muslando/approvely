import type { Content, Status } from '~/types/api'

const MY_TURN: Status[] = ['draft', 'revision_requested', 'approved']

/** The next step is the assigned AM's (same rule as the API's turn=mine). */
export function isMyTurn(c: Content, userId: number): boolean {
  return c.assignee?.id === userId && MY_TURN.includes(c.status)
}

/** One row in the approval queue column (already formatted for display). */
export interface QueueRow { id: number, title: string, date: string, late: boolean, dot: string, sub: string }
export interface QueueGroup { label: string, rows: QueueRow[] }
