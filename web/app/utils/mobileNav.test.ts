import { describe, expect, it } from 'vitest'
import { mobileTabs } from './mobileNav'

describe('mobileTabs', () => {
  it('gives account managers five tabs ending in a "more" sheet', () => {
    const tabs = mobileTabs('account_manager', { myTurn: 9, awaiting: 0 })
    expect(tabs.map(t => t.label)).toEqual(['Özet', 'Kuyruk', 'İçerikler', 'Takvim', 'Daha fazla'])
    expect(tabs[1]).toMatchObject({ to: '/queue', count: 9 })
    expect(tabs[4]).toMatchObject({ action: 'more' })
    expect(tabs[4]?.to).toBeUndefined()
  })

  it('gives clients a home tab, the approval desk with its count, and a profile tab', () => {
    const tabs = mobileTabs('client', { myTurn: 0, awaiting: 3 })
    expect(tabs.map(t => t.label)).toEqual(['Özet', 'Onay', 'İçerikler', 'Takvim', 'Profil'])
    expect(tabs[0]).toMatchObject({ to: '/' })
    expect(tabs[1]).toMatchObject({ to: '/review', count: 3 })
    expect(tabs[4]).toMatchObject({ to: '/settings' })
  })

  it('hides a zero badge', () => {
    expect(mobileTabs('account_manager', { myTurn: 0, awaiting: 0 })[1]?.count).toBeUndefined()
  })
})
