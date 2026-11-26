import type { Transition } from '~/types/api'

/**
 * Shared workflow activity feed: drives the notifications slideover, the
 * unread dot on the bell, and the /activity page.
 * "Unread" = newer than the last time the user opened the feed (cookie).
 */
export function useActivity() {
  const { request } = useApi()
  const open = useState('activity-open', () => false)
  const items = useState<Transition[]>('activity-items', () => [])
  const loaded = useState('activity-loaded', () => false)
  const seenAt = useCookie<string | null>('activity-seen', { default: () => null, maxAge: 60 * 60 * 24 * 365 })

  async function load(limit = 30) {
    try {
      items.value = await request<Transition[]>('/api/activity', { query: { limit } })
      loaded.value = true
    }
    catch { /* toast shown by useApi */ }
  }

  const unread = computed(() => {
    const newest = items.value[0]?.created_at
    if (!newest) return 0
    if (!seenAt.value) return items.value.length
    return items.value.filter(t => t.created_at > seenAt.value!).length
  })

  function markSeen() {
    seenAt.value = items.value[0]?.created_at ?? new Date().toISOString()
  }

  return { open, items, loaded, load, unread, markSeen, seenAt }
}

/** Past-tense sentence for a status change, from the actor's point of view. */
export function transitionVerb(t: Transition): string {
  if (!t.from) return 'içeriği oluşturdu'
  switch (t.to) {
    case 'in_review': return t.from === 'revision_requested' ? 'tekrar onaya gönderdi' : 'onaya gönderdi'
    case 'revision_requested': return 'revizyon istedi'
    case 'approved': return 'onayladı'
    case 'published': return 'yayına aldı'
    default: return t.to_label.toLocaleLowerCase('tr')
  }
}

const rtf = new Intl.RelativeTimeFormat('tr', { numeric: 'auto' })

export function timeAgo(iso: string): string {
  const diff = (new Date(iso).getTime() - Date.now()) / 1000
  const abs = Math.abs(diff)
  if (abs < 60) return 'az önce'
  if (abs < 3600) return rtf.format(Math.round(diff / 60), 'minute')
  if (abs < 86_400) return rtf.format(Math.round(diff / 3600), 'hour')
  if (abs < 86_400 * 7) return rtf.format(Math.round(diff / 86_400), 'day')
  return formatDate(iso)
}
