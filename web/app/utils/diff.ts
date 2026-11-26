export type DiffPart = { type: 'same' | 'add' | 'del', text: string }

/**
 * Word-level diff (LCS over words + whitespace runs). Content bodies are short,
 * so the O(n·m) table is fine; very long inputs fall back to a whole replace.
 */
export function wordDiff(before: string, after: string): DiffPart[] {
  const a = before.split(/(\s+)/).filter(Boolean)
  const b = after.split(/(\s+)/).filter(Boolean)
  if (a.length * b.length > 4_000_000) {
    return [{ type: 'del', text: before }, { type: 'add', text: after }]
  }

  const n = a.length
  const m = b.length
  const dp = Array.from({ length: n + 1 }, () => new Uint32Array(m + 1))
  for (let i = n - 1; i >= 0; i--) {
    for (let j = m - 1; j >= 0; j--) {
      dp[i]![j] = a[i] === b[j] ? dp[i + 1]![j + 1]! + 1 : Math.max(dp[i + 1]![j]!, dp[i]![j + 1]!)
    }
  }

  const out: DiffPart[] = []
  const push = (type: DiffPart['type'], text: string) => {
    const last = out.at(-1)
    if (last?.type === type) last.text += text
    else out.push({ type, text })
  }
  let i = 0
  let j = 0
  while (i < n && j < m) {
    if (a[i] === b[j]) { push('same', a[i]!); i++; j++ }
    else if (dp[i + 1]![j]! >= dp[i]![j + 1]!) push('del', a[i++]!)
    else push('add', b[j++]!)
  }
  while (i < n) push('del', a[i++]!)
  while (j < m) push('add', b[j++]!)
  return out
}

export function diffStats(parts: DiffPart[]) {
  const words = (s: string) => s.trim() ? s.trim().split(/\s+/).length : 0
  return {
    added: parts.filter(p => p.type === 'add').reduce((n, p) => n + words(p.text), 0),
    removed: parts.filter(p => p.type === 'del').reduce((n, p) => n + words(p.text), 0),
  }
}
