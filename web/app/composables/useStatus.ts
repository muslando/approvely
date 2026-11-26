import type { ContentType, Status } from '~/types/api'

type BadgeColor = 'neutral' | 'warning' | 'error' | 'success' | 'info' | 'primary'

/** Presentation only — workflow rules live on the server (allowed_actions). */
export const STATUSES: { value: Status, label: string, color: BadgeColor, dot: string, pill: string }[] = [
  { value: 'draft', label: 'Taslak', color: 'neutral', dot: 'bg-stone-400', pill: 'text-stone-600' },
  { value: 'in_review', label: 'Onayda', color: 'warning', dot: 'bg-brand-500', pill: 'text-brand-700' },
  { value: 'revision_requested', label: 'Revizyon istendi', color: 'error', dot: 'bg-rose-500', pill: 'text-rose-700' },
  { value: 'approved', label: 'Onaylandı', color: 'success', dot: 'bg-emerald-500', pill: 'text-emerald-700' },
  { value: 'published', label: 'Yayında', color: 'info', dot: 'bg-sky-500', pill: 'text-sky-700' },
]

export const CONTENT_TYPES: { value: ContentType, label: string, icon: string }[] = [
  { value: 'instagram', label: 'Instagram', icon: 'i-hugeicons-instagram' },
  { value: 'blog', label: 'Blog', icon: 'i-hugeicons-note-01' },
  { value: 'email', label: 'E-posta', icon: 'i-hugeicons-mail-01' },
  { value: 'banner', label: 'Banner', icon: 'i-hugeicons-image-01' },
  { value: 'video_script', label: 'Video senaryosu', icon: 'i-hugeicons-video-01' },
]

/** Workflow buttons. Secondary (outline) actions render left of the single solid one. */
export const ACTION_LABELS: Record<string, { label: string, icon: string, variant: 'solid' | 'outline', order: number }> = {
  request_revision: { label: 'Revizyon iste', icon: 'i-hugeicons-arrow-turn-backward', variant: 'outline', order: 0 },
  submit: { label: 'Onaya gönder', icon: 'i-hugeicons-sent', variant: 'solid', order: 1 },
  resubmit: { label: 'Tekrar onaya gönder', icon: 'i-hugeicons-sent', variant: 'solid', order: 1 },
  approve: { label: 'Onayla', icon: 'i-hugeicons-tick-02', variant: 'solid', order: 1 },
  publish: { label: 'Yayına al', icon: 'i-hugeicons-rocket-01', variant: 'solid', order: 1 },
}

export function useStatus() {
  const byValue = Object.fromEntries(STATUSES.map(s => [s.value, s]))
  return {
    color: (s: Status) => byValue[s]?.color ?? 'neutral',
    label: (s: Status) => byValue[s]?.label ?? s,
    dot: (s: Status) => byValue[s]?.dot ?? 'bg-stone-400',
    pill: (s: Status) => byValue[s]?.pill ?? 'text-stone-600',
  }
}

export function initials(name?: string | null): string {
  if (!name) return '?'
  const parts = name.trim().split(/\s+/)
  return ((parts[0]?.[0] ?? '') + (parts.length > 1 ? parts.at(-1)![0] : '')).toLocaleUpperCase('tr')
}

const AVATAR_TONES = [
  'bg-stone-900 text-white',
  'bg-[#e8e1d4] text-stone-800',
  'bg-[#d9e4dc] text-emerald-900',
  'bg-[#dde3ee] text-slate-800',
  'bg-[#f1dcd3] text-orange-900',
  'bg-[#e6dfe9] text-stone-800',
]

/** Stable pastel tone per name, so a customer keeps its colour across screens. */
export function avatarTone(name?: string | null): string {
  let h = 0
  for (const ch of name ?? '') h = (h * 31 + ch.charCodeAt(0)) >>> 0
  return AVATAR_TONES[h % AVATAR_TONES.length]!
}

export function typeIcon(t: ContentType): string {
  return CONTENT_TYPES.find(x => x.value === t)?.icon ?? 'i-hugeicons-file-02'
}

const dateFmt = new Intl.DateTimeFormat('tr-TR', { day: 'numeric', month: 'short' })
const dateTimeFmt = new Intl.DateTimeFormat('tr-TR', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' })

export function formatDate(iso: string): string {
  // due dates are calendar days (YYYY-MM-DD); parse as local noon to avoid TZ drift
  return dateFmt.format(new Date(`${iso.slice(0, 10)}T12:00:00`))
}

export function formatDateTime(iso: string): string {
  return dateTimeFmt.format(new Date(iso))
}

export function dueLabel(iso: string, overdue: boolean): string {
  const today = new Date()
  today.setHours(12, 0, 0, 0)
  const due = new Date(`${iso.slice(0, 10)}T12:00:00`)
  const days = Math.round((due.getTime() - today.getTime()) / 86_400_000)
  if (overdue) return `${Math.abs(days)} gün gecikti`
  if (days === 0) return 'Bugün'
  if (days === 1) return 'Yarın'
  return formatDate(iso)
}

/** "3 gündür", "5 saattir" — how long something has been waiting. */
export function waitingFor(iso: string): string {
  const h = Math.max(0, (Date.now() - new Date(iso).getTime()) / 3_600_000)
  if (h < 1) return 'az önce'
  if (h < 24) return `${Math.round(h)} saattir`
  return `${Math.round(h / 24)} gündür`
}

export function waitingDays(iso: string): number {
  return Math.floor((Date.now() - new Date(iso).getTime()) / 86_400_000)
}
