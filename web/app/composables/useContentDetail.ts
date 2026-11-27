import type { ContentDetail } from '~/types/api'

/**
 * One content's detail, keyed per id. ApprovalDetail renders it; pages that already
 * know the id call this too, next to their queue request, so the detail starts loading
 * in parallel instead of after the queue. Same key and handler: one request either way.
 */
export function useContentDetail(id: MaybeRefOrGetter<number>) {
  const { request } = useApi()
  return useAsyncData(
    () => `approval-${toValue(id)}`,
    () => request<ContentDetail>(`/api/contents/${toValue(id)}`),
  )
}
