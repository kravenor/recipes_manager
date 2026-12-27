const DIFFICULTY_LABELS = { easy: "Facile", medium: "Media", hard: "Difficile" }
const FRACTIONS = { 0.25: "¼", 0.5: "½", 0.75: "¾" }
// Unità che si pesano o misurano: "½ cucchiaio" è naturale, "½ g" no
const MEASURED_UNITS = ["g", "gr", "kg", "mg", "ml", "cl", "dl", "l"]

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
  const fraction = FRACTIONS[value - whole]
  if (fraction && !MEASURED_UNITS.includes(unit?.toLowerCase())) return whole ? `${whole}${fraction}` : fraction
  return decimalFormat.format(value)
}

// Testo "320 g", "½ cucchiaio", "q.b."; vuoto se la dose non è indicata
export const formatDose = ({ quantity, unit }, factor = 1) => {
  const amount = Number(quantity) ? formatQuantity(Number(quantity) * factor, unit) : ""
  return [amount, unit].filter(Boolean).join(" ")
}

export const formatCountdown = (seconds) => {
  const pad = (value) => String(value).padStart(2, "0")
  const hours = Math.floor(seconds / 3600)
  const clock = `${pad(Math.floor((seconds % 3600) / 60))}:${pad(seconds % 60)}`
  return hours ? `${hours}:${clock}` : clock
}

export const formatRecipeCount = (count) => (count === 1 ? "1 ricetta" : `${count} ricette`)
