import type { Status } from '~/types/api'

/** Status label + dot colour (spec §5). Workflow rules live on the server. */
export const STATUS_META: Record<Status, { label: string, hex: string }> = {
  draft: { label: 'Taslak', hex: '#D6D3D1' },
  in_review: { label: 'Onayda', hex: '#F7A577' },
  revision_requested: { label: 'Revizyon istendi', hex: '#F15A0F' },
  approved: { label: 'Onaylandı', hex: '#3B82F6' }, // blue: ready, not live yet
  published: { label: 'Yayında', hex: '#16A34A' }, // green: live, done
}

export const STATUS_ORDER: Status[] = ['draft', 'in_review', 'revision_requested', 'approved', 'published']

export const OVERDUE = { text: '#D23F2C', bg: '#FEF5F4' }

/** Workflow buttons. Secondary (outline) actions render left of the single solid one. */
export const ACTION_LABELS: Record<string, { label: string, icon: string, variant: 'solid' | 'outline', order: number }> = {
  request_revision: { label: 'Revizyon iste', icon: 'i-hugeicons-arrow-turn-backward', variant: 'outline', order: 0 },
  submit: { label: 'Onaya gönder', icon: 'i-hugeicons-sent', variant: 'solid', order: 1 },
  resubmit: { label: 'Tekrar onaya gönder', icon: 'i-hugeicons-sent', variant: 'solid', order: 1 },
  approve: { label: 'Onayla', icon: 'i-hugeicons-tick-02', variant: 'solid', order: 1 },
  publish: { label: 'Yayına al', icon: 'i-hugeicons-rocket-01', variant: 'solid', order: 1 },
}
