/** Bottom tab bar items below lg. "more" opens a sheet instead of navigating. */
export type MobileTab = { label: string, icon: string, to?: string, count?: number, action?: 'more' }

export function mobileTabs(role: 'account_manager' | 'client', counts: { myTurn: number, awaiting: number }): MobileTab[] {
  const badge = (n: number) => n || undefined
  if (role === 'account_manager') {
    return [
      { label: 'Özet', icon: 'i-hugeicons-dashboard-square-02', to: '/' },
      { label: 'Kuyruk', icon: 'i-hugeicons-task-done-01', to: '/queue', count: badge(counts.myTurn) },
      { label: 'İçerikler', icon: 'i-hugeicons-files-02', to: '/contents' },
      { label: 'Takvim', icon: 'i-hugeicons-calendar-03', to: '/calendar' },
      { label: 'Daha fazla', icon: 'i-hugeicons-more-horizontal', action: 'more' },
    ]
  }
  return [
    { label: 'Özet', icon: 'i-hugeicons-dashboard-square-02', to: '/' },
    { label: 'Onay', icon: 'i-hugeicons-task-done-01', to: '/review', count: badge(counts.awaiting) },
    { label: 'İçerikler', icon: 'i-hugeicons-files-02', to: '/contents' },
    { label: 'Takvim', icon: 'i-hugeicons-calendar-03', to: '/calendar' },
    { label: 'Profil', icon: 'i-hugeicons-user-circle', to: '/settings' },
  ]
}
