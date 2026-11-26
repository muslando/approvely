/** Customer identity colour (logo circle, sidebar dot): stable per name, from a muted palette + flame. */
export const CUSTOMER_TONES = ['#F15A0F', '#57534E', '#A8A29E', '#26251E']

export function customerTone(name: string): string {
  let h = 0
  for (const ch of name) h = (h * 31 + ch.charCodeAt(0)) >>> 0
  return CUSTOMER_TONES[h % CUSTOMER_TONES.length]!
}
