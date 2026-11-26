import type { Content, Paginated, Transition, User } from '~/types/api'
import type { QueueGroup, QueueRow } from '~/utils/queue'

/**
 * Left-hand queue for the approval screens.
 * AM: "Senin sıran" (turn=mine) + "Müşteride" (turn=waiting).
 * Client: items awaiting approval + "Son kararların" (my last decisions).
 */
export async function useApprovalQueue() {
  const user = useSanctumUser<User>()
  const { request } = useApi()
  const isAm = computed(() => user.value?.role === 'account_manager')

  const { data, refresh } = await useAsyncData(`approval-queue-${user.value?.id ?? 0}`, async () => {
    if (isAm.value) {
      const [mine, waiting] = await Promise.all([
        request<Paginated<Content>>('/api/contents', { query: { turn: 'mine', per_page: 100 } }),
        request<Paginated<Content>>('/api/contents', { query: { turn: 'waiting', per_page: 100 } }),
      ])
      return { first: mine.data, second: waiting.data, decisions: [] as Transition[] }
    }
    const [pending, decisions] = await Promise.all([
      request<Paginated<Content>>('/api/contents', { query: { status: 'in_review', per_page: 100 } }),
      request<Transition[]>('/api/activity', { query: { actor: 'me', limit: 5 } }).catch(() => [] as Transition[]),
    ])
    return { first: pending.data, second: [] as Content[], decisions }
  })

  const amRow = (c: Content): QueueRow => ({
    id: c.id,
    title: c.title,
    date: c.is_overdue ? 'Gecikti' : dueLabel(c.due_date, false),
    late: c.is_overdue,
    dot: STATUS_META[c.status].hex,
    sub: `${c.customer?.name ?? ''} · ${c.status === 'in_review' ? `Onayda, ${waitingFor(c.updated_at)}` : STATUS_META[c.status].label}`,
  })
  const clientRow = (c: Content): QueueRow => ({
    id: c.id,
    title: c.title,
    date: waitingFor(c.updated_at),
    late: c.is_overdue,
    dot: STATUS_META.in_review.hex,
    sub: c.version > 1 ? `v${c.version} · ajans düzeltti` : `v${c.version || 1} · yeni`,
  })

  const groups = computed<QueueGroup[]>(() => {
    const d = data.value
    if (!d) return []
    if (isAm.value) {
      return [
        { label: `Senin sıran · ${d.first.length}`, rows: d.first.map(amRow) },
        { label: `Müşteride · ${d.second.length}`, rows: d.second.map(amRow) },
      ].filter(g => g.rows.length)
    }
    const seen = new Set<number>()
    const decided = d.decisions
      .filter(t => (t.to === 'approved' || t.to === 'revision_requested') && !seen.has(t.content_id) && seen.add(t.content_id))
      .map(t => ({
        id: t.content_id,
        title: t.content_title ?? 'İçerik',
        date: formatDate(t.created_at),
        late: false,
        dot: STATUS_META[t.to].hex,
        sub: t.to === 'approved' ? 'Onayladın' : 'Revizyon istedin',
      }))
    return [
      { label: `${d.first.length} içerik`, rows: d.first.map(clientRow) },
      { label: 'Son kararların', rows: decided },
    ].filter(g => g.rows.length)
  })

  /** Items that still need action (AM: my turn first, then waiting; client: pending). */
  const actionable = computed(() => [...(data.value?.first ?? []), ...(data.value?.second ?? [])].map(c => c.id))
  const pendingCount = computed(() => data.value?.first.length ?? 0)

  return { groups, actionable, pendingCount, refresh, isAm }
}
