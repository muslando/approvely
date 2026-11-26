export interface AnchoredNote { id: number, quote: string, note: string }

export const NOTE_LIMIT = 2000

/** Compose the single revision note the API stores from quoted, anchored notes. */
export function composeRevisionNote(notes: AnchoredNote[], general: string): string {
  const parts = notes
    .filter(n => n.quote.trim())
    .map(n => `“${n.quote.trim()}”${n.note.trim() ? `\n→ ${n.note.trim()}` : ''}`)
  if (general.trim()) parts.push(general.trim())
  return parts.join('\n\n')
}
