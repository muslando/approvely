export type Role = 'account_manager' | 'client'
export type Status = 'draft' | 'in_review' | 'revision_requested' | 'approved' | 'published'
export type ContentType = 'instagram' | 'facebook' | 'linkedin' | 'x' | 'tiktok' | 'youtube' | 'blog' | 'email' | 'banner' | 'video_script'

export interface User {
  id: number
  name: string
  email: string
  avatar_url: string | null
  role: Role
  role_label: string
  customer: { id: number, name: string } | null
}

/** /api/users row (team directory). */
export interface TeamMember extends User {
  assigned_contents_count: number
  created_at: string
}

export interface NamedRef { id: number, name: string }

/** A person reference with an optional profile photo. */
export interface PersonRef extends NamedRef { avatar_url?: string | null }

export interface Transition {
  id: number
  content_id: number
  content_title?: string
  content_customer?: string | null
  from: Status | null
  to: Status
  from_label: string | null
  to_label: string
  user?: { id: number, name: string, avatar_url?: string | null, role: Role }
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
  assignee?: PersonRef
  /** Moves this user may make right now (server rules); on lists and detail. */
  allowed_actions: { action: string, to: Status }[]
  /**
   * API path of the image; for clients, the one that went out for review.
   * Always on detail and the contents list; other lists may leave it out.
   */
  image_url?: string | null
}

export interface ContentDetail extends Content {
  transitions: Transition[]
  image_url: string | null
}

/** Gallery item (/api/media): a content's visible AI image. */
export interface MediaItem {
  id: number
  url: string
  /** Scene prompt; null for clients and for images seeded without one. */
  prompt: string | null
  created_at: string
  content: { id: number, title: string, type: ContentType, status: Status, version: number }
  customer: NamedRef
}

/** AI image generated in the compose form, saved together with the new content. */
export interface DraftImage { image: string, prompt: string }

export interface Paginated<T> {
  data: T[]
  meta: { current_page: number, last_page: number, per_page: number, total: number }
}

export interface Customer {
  id: number
  name: string
  contact_email: string | null
  account_manager: PersonRef | null
  approvers: { id: number, name: string, email: string, avatar_url?: string | null }[]
  contents_count: number
}

export type Period = 'week' | 'month' | 'quarter'

export type StatusCounts = Record<Status, number>

/** In-review contents by days since last submission: [0–1, 2–3, 4–6, 7+]. */
export interface ReviewAging {
  buckets: [number, number, number, number]
  oldest: { id: number, title: string, customer: string | null, days: number } | null
}

export interface AmDashboard {
  role: 'account_manager'
  scope: 'mine' | 'all'
  period: Period
  customer_id: number | null
  kpis: { in_review: number, overdue: number, revision_requested: number, due_this_week: number }
  avg_approval_days: number | null
  first_round_rate: number | null
  review_aging: ReviewAging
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
