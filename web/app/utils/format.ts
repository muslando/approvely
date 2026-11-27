/** Display formatting shared across screens. Calendar days (YYYY-MM-DD) are parsed at local noon to avoid TZ drift. */
export function initials(name?: string | null): string {
  if (!name) return '?'
  const parts = name.trim().split(/\s+/)
  return ((parts[0]?.[0] ?? '') + (parts.length > 1 ? parts.at(-1)![0] : '')).toLocaleUpperCase('tr')
}

const dateFmt = new Intl.DateTimeFormat('tr-TR', { day: 'numeric', month: 'short' })
const dateTimeFmt = new Intl.DateTimeFormat('tr-TR', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' })

const dateLongFmt = new Intl.DateTimeFormat('tr-TR', { day: 'numeric', month: 'long', year: 'numeric' })

/** "14 Aralık 2026" — for inputs where the year must be visible. */
export function formatDateLong(iso: string): string {
  return dateLongFmt.format(new Date(`${iso.slice(0, 10)}T12:00:00`))
}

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
