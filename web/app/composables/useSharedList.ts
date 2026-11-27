import type { Customer, NamedRef, User } from '~/types/api'

// In-flight requests per app instance (per SSR request on the server), so two
// components asking at the same time share one request.
const inflight = new WeakMap<object, Map<string, Promise<unknown>>>()

/**
 * A rarely-changing list (customers, account managers) loaded once per session
 * and shared by every page and component that needs it. Unlike useAsyncData,
 * the data survives navigation (Nuxt purges async data when its page unmounts),
 * so moving between pages does not refetch it. Call refresh() after a change.
 */
export function useSharedList<T>(name: string, url: string) {
  const nuxtApp = useNuxtApp()
  const user = useSanctumUser<User>()
  const { request } = useApi()
  // Keyed per user: a re-login in the same tab starts from an empty list.
  const key = `shared-${name}-${user.value?.id ?? 0}`
  const items = useState<T[] | null>(key, () => null)

  function refresh(): Promise<T[]> {
    let running = inflight.get(nuxtApp)
    if (!running) inflight.set(nuxtApp, running = new Map())
    const pending = running.get(key) as Promise<T[]> | undefined
    if (pending) return pending
    const req = request<T[] | { data: T[] }>(url)
      .then(res => (items.value = Array.isArray(res) ? res : res.data))
      .finally(() => running.delete(key))
    running.set(key, req)
    return req
  }

  /** Resolves from memory when the list is already loaded. */
  const load = (): Promise<T[]> => (items.value ? Promise.resolve(items.value) : refresh())

  return { items, load, refresh }
}

export const useCustomers = () => useSharedList<Customer>('customers', '/api/customers')
export const useAccountManagers = () => useSharedList<NamedRef>('account-managers', '/api/account-managers')
