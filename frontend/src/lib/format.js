import { inflectUnit, isMeasure } from "./units.js"

const DIFFICULTY_LABELS = { easy: "Facile", medium: "Media", hard: "Difficile" }
const FRACTIONS = { 0.25: "¼", 0.33: "⅓", 0.5: "½", 0.67: "⅔", 0.75: "¾" }
const FRACTION_VALUES = { "¼": 1 / 4, "⅓": 1 / 3, "½": 1 / 2, "⅔": 2 / 3, "¾": 3 / 4 }

const decimalFormat = new Intl.NumberFormat("it-IT", { maximumFractionDigits: 2 })

export const DIFFICULTIES = Object.entries(DIFFICULTY_LABELS).map(([value, label]) => ({ value, label }))

export const formatDifficulty = (difficulty) => DIFFICULTY_LABELS[difficulty] || difficulty

export const totalMinutes = (recipe) => (recipe.prep_time || 0) + (recipe.cook_time || 0)

export const formatMinutes = (minutes) => {
  if (minutes < 60) return `${minutes} min`
  const rest = minutes % 60
  return rest ? `${Math.floor(minutes / 60)} h ${rest} min` : `${minutes / 60} h`
}

export const formatQuantity = (quantity, unit) => {
  const value = Number(quantity)
  const whole = Math.floor(value)
  const fraction = FRACTIONS[(value - whole).toFixed(2).replace(/0$/, "")]
  // "½ cucchiaio" è naturale, "½ g" no
  if (fraction && !isMeasure(unit)) return whole ? `${whole}${fraction}` : fraction
  return decimalFormat.format(value)
}

// Legge le quantità come si scrivono a mano: "1/2", "1 1/2", "1½", "1,5", "1.500".
// Restituisce NaN se non è una quantità, null se è vuota.
export const parseQuantity = (text) => {
  const typed = String(text ?? "").trim()
  if (!typed) return null
  const [, whole, numerator, denominator] = typed.match(/^(?:(\d+)\s+)?(\d+)\s*\/\s*(\d+)$/) || []
  if (numerator) return Number(denominator) ? Number(whole || 0) + numerator / denominator : NaN
  const [, units, symbol] = typed.match(/^(\d*)\s*([¼⅓½⅔¾])$/) || []
  if (symbol) return Number(units || 0) + FRACTION_VALUES[symbol]
  if (/^\d{1,3}(\.\d{3})+$/.test(typed)) return Number(typed.replaceAll(".", ""))
  return /^\d+(?:[.,]\d+)?$/.test(typed) ? Number(typed.replace(",", ".")) : NaN
}

export const quantityToText = (quantity) => (Number(quantity) ? String(Number(quantity)).replace(".", ",") : "")

// Testo "320 g", "½ cucchiaio", "q.b."; vuoto se la dose non è indicata
export const formatDose = ({ quantity, unit }, factor = 1) => {
  const amount = Number(quantity) * factor
  return [amount && formatQuantity(amount, unit), inflectUnit(unit, amount)].filter(Boolean).join(" ")
}

export const formatCountdown = (seconds) => {
  const pad = (value) => String(value).padStart(2, "0")
  const hours = Math.floor(seconds / 3600)
  const clock = `${pad(Math.floor((seconds % 3600) / 60))}:${pad(seconds % 60)}`
  return hours ? `${hours}:${clock}` : clock
}

export const formatRecipeCount = (count) => (count === 1 ? "1 ricetta" : `${count} ricette`)
