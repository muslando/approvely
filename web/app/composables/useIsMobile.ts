/**
 * Below lg (1024px) the app uses its mobile shell. False during SSR and until mounted;
 * layout-critical parts use CSS (`lg:hidden`) instead, this only picks between components
 * that cannot both render (Drawer vs Modal).
 */
export function useIsMobile() {
  const mobile = useState('is-mobile', () => false)
  if (import.meta.client) {
    onMounted(() => {
      const query = window.matchMedia('(max-width: 1023.98px)')
      const sync = () => { mobile.value = query.matches }
      sync()
      query.addEventListener('change', sync)
      onBeforeUnmount(() => query.removeEventListener('change', sync))
    })
  }
  return mobile
}
