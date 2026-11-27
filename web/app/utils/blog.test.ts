import { describe, expect, it } from 'vitest'
import { blogBlocks } from './blog'

describe('blogBlocks', () => {
  it('turns "## " lines into headings and the text under them into paragraphs', () => {
    expect(blogBlocks('Giriş cümlesi.\n\n## 1. Enginar\nLimonlu suda bekletilir.\nSoğuk servis edilir.\n\n## 2. Bulgur\nTek tepside.')).toEqual([
      { kind: 'p', text: 'Giriş cümlesi.' },
      { kind: 'h', text: '1. Enginar' },
      { kind: 'p', text: 'Limonlu suda bekletilir.\nSoğuk servis edilir.' },
      { kind: 'h', text: '2. Bulgur' },
      { kind: 'p', text: 'Tek tepside.' },
    ])
  })

  it('keeps plain text as paragraphs split on blank lines', () => {
    expect(blogBlocks('Bir.\n\nİki.')).toEqual([{ kind: 'p', text: 'Bir.' }, { kind: 'p', text: 'İki.' }])
  })

  it('returns nothing for blank text', () => {
    expect(blogBlocks('  \n ')).toEqual([])
  })
})
