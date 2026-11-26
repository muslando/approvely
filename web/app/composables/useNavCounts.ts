import type { Content, Customer, Paginated, User } from '~/types/api'

/**
 * Sidebar counters. AM: my-turn total + customers with content counts.
 * Client: items awaiting my approval. Call refresh() after a transition.
 */
export function useNavCounts() {
  const user = useSanctumUser<User>()
  const { request } = useApi()
  const myTurn = useState('nav-my-turn', () => 0)
  const awaiting = useState('nav-awaiting', () => 0)
  const customers = useState<{ id: number, name: string, count: number }[]>('nav-customers', () => [])

  async function refresh() {
    if (!user.value) return
    if (user.value.role === 'account_manager') {
      const [turn, list] = await Promise.all([
        request<Paginated<Content>>('/api/contents', { query: { turn: 'mine', per_page: 1 } }),
        request<Customer[] | { data: Customer[] }>('/api/customers'),
      ])
      myTurn.value = turn.meta.total
      const rows = Array.isArray(list) ? list : list.data
      customers.value = rows.map(c => ({ id: c.id, name: c.name, count: c.contents_count }))
    }
    else {
      const res = await request<Paginated<Content>>('/api/contents', { query: { status: 'in_review', per_page: 1 } })
      awaiting.value = res.meta.total
    }
  }

  return { myTurn, awaiting, customers, refresh }
}
