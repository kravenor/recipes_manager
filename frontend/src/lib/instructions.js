const NUMBERED_LINE = /^\s*\d+\s*[.)]\s+/
const LIST_MARKER = /^\s*(?:\d+\s*[.)]|[-•*])\s+/

const DURATION =
  /(?<![\d.,])(\d+(?:[.,]\d+)?)(?:\s*[-–]\s*\d+)?\s*(ore|ora|h|minuti|minuto|min|secondi|sec)(?![\p{L}\d])(?:\s+e\s+(?:(\d+)\s*(?:minuti|min)(?!\p{L})|(mezza)(?!\p{L})))?|(?<!\p{L})(un|mezz)[’']ora(?:\s+e\s+(mezza)(?!\p{L}))?/giu

const splitNumberedLines = (block) => {
  const lines = block.split("\n")
  if (lines.filter((line) => NUMBERED_LINE.test(line)).length < 2) return [block]
  return lines.reduce((steps, line) => {
    if (NUMBERED_LINE.test(line) || !steps.length) return [...steps, line]
    return [...steps.slice(0, -1), `${steps.at(-1)}\n${line}`]
  }, [])
}

// I passaggi sono separati da righe vuote o numerati; altrimenti vale una riga per passaggio
export const splitSteps = (instructions) => {
  const text = (instructions || "").replace(/\r\n/g, "\n").trim()
  const blocks = text.split(/\n\s*\n/).flatMap(splitNumberedLines)
  const steps = blocks.length > 1 ? blocks : text.split("\n")
  return steps.map((step) => step.replace(LIST_MARKER, "").trim()).filter(Boolean)
}

const toSeconds = ([, amount, unit, extraMinutes, half, article, articleHalf]) => {
  if (article) return article.toLowerCase() === "mezz" ? 1800 : articleHalf ? 5400 : 3600
  const value = Number(amount.replace(",", "."))
  if (/^s/i.test(unit)) return Math.round(value)
  if (/^m/i.test(unit)) return Math.round(value * 60)
  return Math.round(value * 3600) + Number(extraMinutes || 0) * 60 + (half ? 1800 : 0)
}

// Divide il testo in segmenti; quelli con una durata ("10-12 minuti") hanno `seconds`.
// Per gli intervalli vale il minimo: meglio controllare la cottura prima che dopo.
export const findDurations = (text) => {
  const segments = []
  let position = 0
  for (const match of text.matchAll(DURATION)) {
    const seconds = toSeconds(match)
    if (!seconds) continue
    if (match.index > position) segments.push({ text: text.slice(position, match.index) })
    segments.push({ text: match[0], seconds })
    position = match.index + match[0].length
  }
  if (position < text.length) segments.push({ text: text.slice(position) })
  return segments
}
