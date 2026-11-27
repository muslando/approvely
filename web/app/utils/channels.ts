import type { ContentType } from '~/types/api'

export interface ChannelMeta { value: ContentType, label: string, group: 'social' | 'other', icon: string }

/** Channel order, grouping and icon. Social channels use colored brand logos. */
export const CHANNELS: ChannelMeta[] = [
  { value: 'instagram', label: 'Instagram', group: 'social', icon: 'i-brand-instagram' },
  { value: 'facebook', label: 'Facebook', group: 'social', icon: 'i-logos-facebook' },
  { value: 'linkedin', label: 'LinkedIn', group: 'social', icon: 'i-logos-linkedin-icon' },
  { value: 'x', label: 'X', group: 'social', icon: 'i-logos-x' },
  { value: 'tiktok', label: 'TikTok', group: 'social', icon: 'i-logos-tiktok-icon' },
  { value: 'youtube', label: 'YouTube', group: 'social', icon: 'i-logos-youtube-icon' },
  { value: 'email', label: 'E-posta', group: 'other', icon: 'i-hugeicons-mail-01' },
  { value: 'blog', label: 'Blog', group: 'other', icon: 'i-hugeicons-note-01' },
  { value: 'banner', label: 'Banner', group: 'other', icon: 'i-hugeicons-image-01' },
  { value: 'video_script', label: 'Video senaryosu', group: 'other', icon: 'i-hugeicons-video-01' },
]

/** Channels whose preview has an image slot the AI can fill (cover image for video channels). */
const IMAGE_CHANNELS = new Set<ContentType>(['instagram', 'facebook', 'linkedin', 'x', 'tiktok', 'youtube', 'blog', 'banner'])
export function hasPreviewImage(t: ContentType): boolean {
  return IMAGE_CHANNELS.has(t)
}

export function channel(t: ContentType): ChannelMeta {
  return CHANNELS.find(c => c.value === t) ?? CHANNELS[CHANNELS.length - 1]!
}
