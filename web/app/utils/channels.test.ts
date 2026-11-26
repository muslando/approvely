import { describe, expect, it } from 'vitest'
import { CHANNELS, channel } from './channels'

describe('channels', () => {
  it('lists ten channels, six of them social', () => {
    expect(CHANNELS).toHaveLength(10)
    expect(CHANNELS.filter(c => c.group === 'social').map(c => c.value)).toEqual(['instagram', 'facebook', 'linkedin', 'x', 'tiktok', 'youtube'])
  })

  it('uses colored brand logos for social channels', () => {
    expect(channel('linkedin')).toMatchObject({ label: 'LinkedIn', icon: 'i-logos-linkedin-icon' })
    expect(channel('email')).toMatchObject({ label: 'E-posta', group: 'other', icon: 'i-hugeicons-mail-01' })
  })
})
