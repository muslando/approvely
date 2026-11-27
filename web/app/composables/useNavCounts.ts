import type { Content, Paginated, User } from '~/types/api'

/**
 * Sidebar counters. AM: my-turn total + customers with content counts.
 * Client: items awaiting my approval. Call refresh() after a transition.
 * The customer list is the shared one (useCustomers), so pages reuse it.
 */
export function useNavCounts() {
  const user = useSanctumUser<User>()
  const { request } = useApi()
  const shared = useCustomers()
  const myTurn = useState('nav-my-turn', () => 0)
  const awaiting = useState('nav-awaiting', () => 0)
  const customers = computed(() => (shared.items.value ?? []).map(c => ({ id: c.id, name: c.name, count: c.contents_count })))

  async function refresh() {
    if (!user.value) return
    if (user.value.role === 'account_manager') {
      const [turn] = await Promise.all([
        request<Paginated<Content>>('/api/contents', { query: { turn: 'mine', per_page: 1 } }),
        shared.refresh(),
      ])
      myTurn.value = turn.meta.total
    }
    else {
      const res = await request<Paginated<Content>>('/api/contents', { query: { status: 'in_review', per_page: 1 } })
      awaiting.value = res.meta.total
    }
  }

  return { myTurn, awaiting, customers, refresh }
}
