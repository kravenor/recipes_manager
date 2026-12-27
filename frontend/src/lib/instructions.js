const NUMBERED_LINE = /^\s*\d+\s*[.)]\s+/
const LIST_MARKER = /^\s*(?:\d+\s*[.)]|[-•*])\s+/
const SENTENCE_END = /(?<=[.!?])\s+(?=\p{Lu})/u
const SECTION_TITLE = /^[^.!?\n]{1,60}:$/

// Oltre questa lunghezza un blocco unico è un muro di testo da leggere ai fornelli
const LONG_BLOCK_LENGTH = 220
const SHORT_SENTENCE_LENGTH = 30

const splitNumberedLines = (block) => {
  const lines = block.split("\n")
  if (lines.filter((line) => NUMBERED_LINE.test(line)).length < 2) return [block]
  return lines.reduce((steps, line) => {
    if (NUMBERED_LINE.test(line) || !steps.length) return [...steps, line]
    return [...steps.slice(0, -1), `${steps.at(-1)}\n${line}`]
  }, [])
}

// Le frasi brevi ("Sala.") restano unite alla precedente
const splitSentences = (block) =>
  block.split(SENTENCE_END).reduce((steps, sentence) => {
    if (steps.length && sentence.length < SHORT_SENTENCE_LENGTH) return [...steps.slice(0, -1), `${steps.at(-1)} ${sentence}`]
    return [...steps, sentence]
  }, [])

// "Per la crema:" non è un passaggio: introduce il successivo
const attachSectionTitles = (steps) => {
  const result = []
  let title = ""
  for (const step of steps) {
    if (SECTION_TITLE.test(step)) title += `${step}\n`
    else {
      result.push(title + step)
      title = ""
    }
  }
  return title ? [...result, title.trim()] : result
}

// I passaggi sono separati da righe vuote o numerati; altrimenti vale una riga per passaggio,
// e se c'è un solo lungo paragrafo una frase per passaggio
export const splitSteps = (instructions) => {
  const text = (instructions || "").replace(/\r\n/g, "\n").trim()
  const blocks = text.split(/\n\s*\n/).flatMap(splitNumberedLines)
  const candidates = blocks.length > 1 ? blocks : text.split("\n")
  const steps = candidates.length === 1 && text.length > LONG_BLOCK_LENGTH ? splitSentences(text) : candidates
  return attachSectionTitles(steps.map((step) => step.replace(LIST_MARKER, "").trim()).filter(Boolean))
}

const NUMBER_WORDS = {
  un: 1, uno: 1, una: 1, due: 2, tre: 3, quattro: 4, cinque: 5, sei: 6, sette: 7, otto: 8, nove: 9, dieci: 10,
  dodici: 12, quindici: 15, venti: 20, venticinque: 25, trenta: 30, quaranta: 40, quarantacinque: 45, cinquanta: 50, sessanta: 60, novanta: 90,
}
const NUMBER = `(?:\\d+(?:[.,]\\d+)?|${Object.keys(NUMBER_WORDS).sort((a, b) => b.length - a.length).join("|")})`
const RANGE = `(?<amount>${NUMBER})(?:(?:\\s*[-–/]\\s*|\\s+(?:a|o|e)\\s+(?:i\\s+|le\\s+)?)${NUMBER})?`
const END = "(?![\\p{L}\\d])"
const FRACTION_OF_HOUR = "mezza|mezzo|un\\s+quarto|tre\\s+quarti"

const DURATION = new RegExp(
  "(?<![\\p{L}\\d.,/])(?:" + [
    `(?<compactHours>\\d+)\\s*h\\s*(?<compactMinutes>\\d{2})(?:\\s*(?:minuti|min|m))?${END}`,
    `(?<quarter>un\\s+quarto|tre\\s+quarti)\\s+d[’']ora${END}`,
    `(?<halfHour>mezz[’']?\\s?ora)${END}`,
    `(?:un[’']\\s?ora|${RANGE}\\s*(?<unit>ore|ora|h|minuti|minuto|min|secondi|secondo|sec))${END}` +
      `(?:\\s+e\\s+(?<extraFraction>${FRACTION_OF_HOUR})${END}|(?:\\s*,\\s*|\\s+e\\s+|\\s+)(?<extra>${NUMBER})\\s*(?:minuti|min)${END})?`,
    `(?<prime>\\d+)\\s*[′’'](?![\\p{L}\\d’'])`,
  ].join("|") + ")",
  "giu",
)

const FRACTION_SECONDS = { mezz: 1800, mezza: 1800, mezzo: 1800, "un quarto": 900, "tre quarti": 2700 }

const fractionSeconds = (text) => FRACTION_SECONDS[text.toLowerCase().replace(/\s+/g, " ")]

const toNumber = (text) => NUMBER_WORDS[text.toLowerCase()] ?? Number(text.replace(",", "."))

const toSeconds = (groups) => {
  if (groups.compactHours) return groups.compactHours * 3600 + groups.compactMinutes * 60
  if (groups.quarter) return fractionSeconds(groups.quarter)
  if (groups.halfHour) return 1800
  if (groups.prime) return groups.prime * 60
  const amount = groups.amount ? toNumber(groups.amount) : 1
  if (/^s/i.test(groups.unit)) return Math.round(amount)
  if (/^m/i.test(groups.unit)) return Math.round(amount * 60)
  const extra = groups.extraFraction ? fractionSeconds(groups.extraFraction) : toNumber(groups.extra || "0") * 60
  return Math.round(amount * 3600 + extra)
}

// Divide il testo in segmenti; quelli con una durata ("10-12 minuti") hanno `seconds`.
// Per gli intervalli vale il minimo: meglio controllare la cottura prima che dopo.
export const findDurations = (text) => {
  const segments = []
  let position = 0
  for (const match of text.matchAll(DURATION)) {
    const seconds = toSeconds(match.groups)
    if (!seconds) continue
    if (match.index > position) segments.push({ text: text.slice(position, match.index) })
    segments.push({ text: match[0], seconds })
    position = match.index + match[0].length
  }
  if (position < text.length) segments.push({ text: text.slice(position) })
  return segments
}
