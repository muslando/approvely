import type { Status } from '~/types/api'

/** Status label + dot colour (spec §5). Workflow rules live on the server. */
export const STATUS_META: Record<Status, { label: string, hex: string }> = {
  draft: { label: 'Taslak', hex: '#D6D3D1' },
  in_review: { label: 'Onayda', hex: '#F7A577' },
  revision_requested: { label: 'Revizyon istendi', hex: '#F15A0F' },
  approved: { label: 'Onaylandı', hex: '#16A34A' },
  published: { label: 'Yayında', hex: '#26251E' },
}

export const STATUS_ORDER: Status[] = ['draft', 'in_review', 'revision_requested', 'approved', 'published']

export const OVERDUE = { text: '#D23F2C', bg: '#FEF5F4' }
