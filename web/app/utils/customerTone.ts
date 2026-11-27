/**
 * Customer identity gradient (sidebar avatar, customer cards).
 * Hue walks the colour wheel by the golden angle per customer id, so every customer
 * gets a visibly different hue (no hash collisions) and the same customer always looks the same.
 */
const GOLDEN_ANGLE = 137.508

export function customerHue(id: number): number {
  return Math.round((((id * GOLDEN_ANGLE) % 360) + 360) % 360)
}

export function customerGradient(id: number): string {
  const h = customerHue(id)
  return `linear-gradient(135deg, oklch(0.84 0.13 ${h}) 0%, oklch(0.62 0.19 ${(h + 40) % 360}) 100%)`
}
