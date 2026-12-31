// Unità convertibili tra loro, espresse in quella di base
const MEASURES = {
  g: { base: "g", ratio: 1 }, gr: { base: "g", ratio: 1 }, grammo: { base: "g", ratio: 1 }, grammi: { base: "g", ratio: 1 },
  mg: { base: "g", ratio: 0.001 }, hg: { base: "g", ratio: 100 }, etto: { base: "g", ratio: 100 }, etti: { base: "g", ratio: 100 },
  kg: { base: "g", ratio: 1000 }, chilo: { base: "g", ratio: 1000 }, chili: { base: "g", ratio: 1000 },
  ml: { base: "ml", ratio: 1 }, cl: { base: "ml", ratio: 10 }, dl: { base: "ml", ratio: 100 },
  l: { base: "ml", ratio: 1000 }, lt: { base: "ml", ratio: 1000 }, litro: { base: "ml", ratio: 1000 }, litri: { base: "ml", ratio: 1000 },
}
const LARGE_UNITS = { g: "kg", ml: "l" }

const PLURALS = {
  cucchiaio: "cucchiai", cucchiaino: "cucchiaini", spicchio: "spicchi", pizzico: "pizzichi", foglia: "foglie",
  fetta: "fette", bicchiere: "bicchieri", tazza: "tazze", tazzina: "tazzine", rametto: "rametti", ciuffo: "ciuffi",
  mazzetto: "mazzetti", bustina: "bustine", vasetto: "vasetti", scatola: "scatole", noce: "noci", manciata: "manciate",
}
const SINGULARS = Object.fromEntries(Object.entries(PLURALS).map(([singular, plural]) => [plural, singular]))

const clean = (unit) => (unit || "").trim().toLowerCase().replace(/^(g|gr|kg|ml|cl|dl|l|lt)\.$/, "$1")

export const isMeasure = (unit) => clean(unit) in MEASURES

// "1 cucchiaio", "1½ cucchiai"; le unità sconosciute restano come sono state scritte
export const inflectUnit = (unit, quantity) => {
  const singular = SINGULARS[clean(unit)] || clean(unit)
  if (!quantity || !(singular in PLURALS)) return unit || ""
  return quantity > 1 ? PLURALS[singular] : singular
}

// Porta "1 kg" e "1000 g", o "cucchiaio" e "cucchiai", alla stessa unità per poterli sommare
export const toBaseUnit = (quantity, unit) => {
  const name = clean(unit)
  const measure = MEASURES[name]
  if (measure && quantity) return { quantity: quantity * measure.ratio, unit: measure.base }
  return { quantity, unit: measure?.base || SINGULARS[name] || name }
}

export const toReadableUnit = ({ quantity, unit }) =>
  quantity >= 1000 && LARGE_UNITS[unit] ? { quantity: quantity / 1000, unit: LARGE_UNITS[unit] } : { quantity, unit }
