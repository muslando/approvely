import type { AsyncDataRequestStatus } from '#app'

/**
 * True only when a refetch takes longer than `delay` ms. Fast refetches then
 * swap data in place instead of flashing the old content at reduced opacity.
 */
export function useSlowPending(status: Ref<AsyncDataRequestStatus>, delay = 250) {
  const slow = ref(false)
  let timer: ReturnType<typeof setTimeout> | undefined
  watch(status, (s) => {
    clearTimeout(timer)
    if (s === 'pending') timer = setTimeout(() => { slow.value = true }, delay)
    else slow.value = false
  })
  onScopeDispose(() => clearTimeout(timer))
  return slow
}
