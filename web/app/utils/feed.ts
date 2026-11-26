import type { Transition } from '~/types/api'
import { istanbulDate } from './calendar'

const longDay = new Intl.DateTimeFormat('tr-TR', { timeZone: 'Europe/Istanbul', day: 'numeric', month: 'long' })

/** Group newest-first transitions by Istanbul day: "Bugün", "Dün", "20 Kasım". */
export function groupByDay(items: Transition[], now: Date): { label: string, items: Transition[] }[] {
  const today = istanbulDate(now)
  const yesterday = istanbulDate(new Date(now.getTime() - 86_400_000))
  const groups: { key: string, label: string, items: Transition[] }[] = []
  for (const t of items) {
    const at = new Date(t.created_at)
    const key = istanbulDate(at)
    let g = groups.at(-1)
    if (!g || g.key !== key) {
      g = { key, label: key === today ? 'Bugün' : key === yesterday ? 'Dün' : longDay.format(at), items: [] }
      groups.push(g)
    }
    g.items.push(t)
  }
  return groups.map(({ label, items }) => ({ label, items }))
}
