import { formatDose } from "./format.js"
import { normalizeName } from "./ingredients.js"
import { toBaseUnit, toReadableUnit } from "./units.js"

const createItem = (ingredient, factor) => {
  const { quantity, unit } = toBaseUnit(Number(ingredient.quantity) * factor || null, ingredient.unit)
  return {
    key: `${normalizeName(ingredient.name)}|${unit}`,
    name: ingredient.name,
    unit,
    quantity,
    category: ingredient.category || "",
    checked: false,
  }
}

const mergeItem = (current, added) => {
  // Già comprato: serve solo la nuova quantità
  if (current.checked) return added
  return { ...current, quantity: (current.quantity || 0) + (added.quantity || 0) || null }
}

// Somma le quantità di ingredienti uguali, purché le unità siano compatibili
export const addIngredients = (items, ingredients, factor = 1) =>
  ingredients.reduce((list, ingredient) => {
    const added = createItem(ingredient, factor)
    const exists = list.some((item) => item.key === added.key)
    return exists ? list.map((item) => (item.key === added.key ? mergeItem(item, added) : item)) : [...list, added]
  }, items)

const OTHER = "Altro"

export const groupByCategory = (items) => {
  const groups = new Map()
  for (const item of items) {
    const category = item.category || OTHER
    groups.set(category, [...(groups.get(category) || []), item])
  }
  return [...groups]
    .map(([category, groupItems]) => ({
      category,
      items: groupItems.sort((a, b) => a.name.localeCompare(b.name, "it")),
    }))
    .sort((a, b) => (a.category === OTHER) - (b.category === OTHER) || a.category.localeCompare(b.category, "it"))
}

export const formatItemDose = (item) => formatDose(toReadableUnit(item))

export const toPlainText = (items) =>
  items
    .filter((item) => !item.checked)
    .map((item) => `- ${[item.name, formatItemDose(item)].filter(Boolean).join(", ")}`)
    .join("\n")
