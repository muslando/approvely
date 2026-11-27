import type { Content, Status, Transition } from '~/types/api'

/** Test-only builders (not imported by app code). */
export function content(over: Partial<Content> & { id: number }): Content {
  return {
    title: `İçerik ${over.id}`, type: 'instagram', type_label: 'Instagram', status: 'draft', status_label: 'Taslak',
    is_editable: true, due_date: '2026-12-01', is_overdue: false, version: 1, tone: null, brief: null, body: null,
    published_at: null, updated_at: '2026-11-26T10:00:00+03:00', assignee: { id: 1, name: 'Elif Aksoy' }, allowed_actions: [],
    ...over,
  }
}

export function transition(id: number, created_at: string, to: Status = 'in_review'): Transition {
  return { id, content_id: 1, from: 'draft', to, from_label: 'Taslak', to_label: 'Onayda', note: null, version: 1, body_snapshot: null, created_at }
}
