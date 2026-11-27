/**
 * Every toast gets an icon from its colour (success ✓, error !, warning △, info i), so call sites
 * only pass `color`. Works on Nuxt UI's shared toast state, so it covers all current and future toasts.
 */
const ICONS: Record<string, string> = {
  success: 'i-hugeicons-checkmark-circle-02',
  error: 'i-hugeicons-alert-circle',
  warning: 'i-hugeicons-alert-02',
  info: 'i-hugeicons-information-circle',
}

export default defineNuxtPlugin(() => {
  const toasts = useState<{ icon?: string, color?: string }[]>('toasts', () => [])
  watch(toasts, (list) => {
    for (const t of list) if (!t.icon && t.color && ICONS[t.color]) t.icon = ICONS[t.color]
  }, { deep: true, immediate: true })
})
