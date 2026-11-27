export type BlogBlock = { kind: 'h' | 'p', text: string }

/** Blog body → headings ("## " lines) and paragraphs (blank-line separated), for the preview. */
export function blogBlocks(body: string): BlogBlock[] {
  const blocks: BlogBlock[] = []
  let para: string[] = []
  const flush = () => {
    if (para.length) blocks.push({ kind: 'p', text: para.join('\n') })
    para = []
  }
  for (const raw of body.split('\n')) {
    const line = raw.trimEnd()
    if (line.startsWith('## ')) {
      flush()
      blocks.push({ kind: 'h', text: line.slice(3).trim() })
    }
    else if (!line.trim()) flush()
    else para.push(line)
  }
  flush()
  return blocks
}
