export type Role = 'account_manager' | 'client'
export type Status = 'draft' | 'in_review' | 'revision_requested' | 'approved' | 'published'
export type ContentType = 'instagram' | 'blog' | 'email' | 'banner' | 'video_script'

export interface User {
  id: number
  name: string
  email: string
  role: Role
  role_label: string
  customer: { id: number, name: string } | null
}

export interface Ref { id: number, name: string }

export interface Transition {
  id: number
  content_id: number
  content_title?: string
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
  customer?: Ref
  assignee?: Ref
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
  account_manager: Ref | null
  approvers: { id: number, name: string, email: string }[]
  contents_count: number
}

export type StatusCounts = Record<Status, number>

export interface AmDashboard {
  role: 'account_manager'
  scope: 'mine' | 'all'
  kpis: { in_review: number, overdue: number, revision_requested: number, due_this_week: number }
  urgent: Content[]
  by_customer: { customer: Ref, counts: StatusCounts, overdue: number }[]
}

export interface ClientDashboard {
  role: 'client'
  kpis: { in_review: number, revision_requested: number, approved: number, published: number }
  awaiting: Content[]
  recent_transitions: Transition[]
}
