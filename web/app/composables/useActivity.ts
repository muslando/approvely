import type { Transition } from '~/types/api'

export type ActivityActor = 'all' | 'client' | 'me'

/** Activity feed (newest first, last 100), filtered by who acted; grouped by Istanbul day. */
export async function useActivity(actor: Ref<ActivityActor>) {
  const { request } = useApi()
  const { data, status } = await useAsyncData(
    'activity-feed',
    () => request<Transition[]>('/api/activity', { query: { limit: 100, actor: actor.value === 'all' ? undefined : actor.value } }),
    { watch: [actor] },
  )
  const groups = computed(() => groupByDay(data.value ?? [], new Date()))
  return { items: data, groups, status }
}

/** Past-tense verb for a status change (third person). */
export function transitionVerb(t: Transition): string {
  if (!t.from) return 'oluşturdu'
  switch (t.to) {
    case 'in_review': return t.from === 'revision_requested' ? 'tekrar onaya gönderdi' : 'onaya gönderdi'
    case 'revision_requested': return 'revizyon istedi'
    case 'approved': return 'onayladı'
    case 'published': return 'yayınladı'
    default: return t.to_label.toLocaleLowerCase('tr')
  }
}
