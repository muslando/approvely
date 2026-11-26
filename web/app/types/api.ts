export type Role = 'account_manager' | 'client'
export type Status = 'draft' | 'in_review' | 'revision_requested' | 'approved' | 'published'
export type ContentType = 'instagram' | 'facebook' | 'linkedin' | 'x' | 'tiktok' | 'youtube' | 'blog' | 'email' | 'banner' | 'video_script'

export interface User {
  id: number
  name: string
  email: string
  role: Role
  role_label: string
  customer: { id: number, name: string } | null
}

export interface NamedRef { id: number, name: string }

export interface Transition {
  id: number
  content_id: number
  content_title?: string
  content_customer?: string | null
  from: Status | null
  to: Status
  from_label: string | null
  to_label: string
  user?: { id: number, name: string, role: Role }
  note: string | null
  version: number
  body_snapshot: string | null
  created_at: string
}

export interface Content {
  id: number
  title: string
  type: ContentType
  type_label: string
  status: Status
  status_label: string
  is_editable: boolean
  due_date: string
  is_overdue: boolean
  version: number
  tone: string | null
  brief: string | null
  body: string | null
  published_at: string | null
  updated_at: string
  /** Latest client revision note; only set while status is revision_requested. */
  revision_note?: string | null
  customer?: NamedRef
  assignee?: NamedRef
}

export interface ContentDetail extends Content {
  allowed_actions: { action: string, to: Status }[]
  transitions: Transition[]
}

export interface Paginated<T> {
  data: T[]
  meta: { current_page: number, last_page: number, per_page: number, total: number }
}

export interface Customer {
  id: number
  name: string
  contact_email: string | null
  account_manager: NamedRef | null
  approvers: { id: number, name: string, email: string }[]
  contents_count: number
}

export type Period = 'week' | 'month' | 'quarter'

export type StatusCounts = Record<Status, number>

export interface AmDashboard {
  role: 'account_manager'
  scope: 'mine' | 'all'
  period: Period
  customer_id: number | null
  kpis: { in_review: number, overdue: number, revision_requested: number, due_this_week: number }
  avg_approval_days: number | null
  first_round_rate: number | null
  funnel: { created: number, submitted: number, approved: number, published: number }
  due_by_day: { date: string, count: number }[]
  urgent: Content[]
  by_customer: { customer: NamedRef, counts: StatusCounts, overdue: number }[]
}

export interface ClientDashboard {
  role: 'client'
  kpis: { in_review: number, revision_requested: number, approved: number, published: number }
  awaiting: Content[]
  recent_transitions: Transition[]
}

/** Editable meta fields on the content detail (AM). */
export interface InfoDraft { title: string, due_date: string, assignee_id: number }
