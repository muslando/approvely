import type { ContentType, Status } from '~/types/api'

type BadgeColor = 'neutral' | 'warning' | 'error' | 'success' | 'info' | 'primary'

/** Presentation only — workflow rules live on the server (allowed_actions). */
export const STATUSES: { value: Status, label: string, color: BadgeColor, dot: string }[] = [
  { value: 'draft', label: 'Taslak', color: 'neutral', dot: 'bg-zinc-400' },
  { value: 'in_review', label: 'Onayda', color: 'warning', dot: 'bg-amber-500' },
  { value: 'revision_requested', label: 'Revizyon istendi', color: 'error', dot: 'bg-orange-500' },
  { value: 'approved', label: 'Onaylandı', color: 'success', dot: 'bg-emerald-500' },
  { value: 'published', label: 'Yayında', color: 'info', dot: 'bg-sky-500' },
]

export const CONTENT_TYPES: { value: ContentType, label: string, icon: string }[] = [
  { value: 'instagram', label: 'Instagram', icon: 'i-lucide-instagram' },
  { value: 'blog', label: 'Blog', icon: 'i-lucide-file-text' },
  { value: 'email', label: 'E-posta', icon: 'i-lucide-mail' },
  { value: 'banner', label: 'Banner', icon: 'i-lucide-image' },
  { value: 'video_script', label: 'Video senaryosu', icon: 'i-lucide-clapperboard' },
]

export const ACTION_LABELS: Record<string, { label: string, icon: string, color: BadgeColor, variant: 'solid' | 'outline' }> = {
  submit: { label: 'Onaya gönder', icon: 'i-lucide-send', color: 'primary', variant: 'solid' },
  resubmit: { label: 'Tekrar onaya gönder', icon: 'i-lucide-send', color: 'primary', variant: 'solid' },
  approve: { label: 'Onayla', icon: 'i-lucide-check', color: 'success', variant: 'solid' },
  request_revision: { label: 'Revizyon iste', icon: 'i-lucide-rotate-ccw', color: 'warning', variant: 'outline' },
  publish: { label: 'Yayına al', icon: 'i-lucide-rocket', color: 'info', variant: 'solid' },
}

export function useStatus() {
  const byValue = Object.fromEntries(STATUSES.map(s => [s.value, s]))
  return {
    color: (s: Status) => byValue[s]?.color ?? 'neutral',
    label: (s: Status) => byValue[s]?.label ?? s,
    dot: (s: Status) => byValue[s]?.dot ?? 'bg-zinc-400',
  }
}

export function typeIcon(t: ContentType): string {
  return CONTENT_TYPES.find(x => x.value === t)?.icon ?? 'i-lucide-file'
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
