import { normalizeName } from "./ingredients.js"

const itemKey = ({ name, unit }) => `${normalizeName(name)}|${(unit || "").trim().toLowerCase()}`

const createItem = (ingredient, factor) => ({
  key: itemKey(ingredient),
  name: ingredient.name,
  unit: ingredient.unit || "",
  quantity: Number(ingredient.quantity) * factor || null,
  category: ingredient.category || "",
  checked: false,
})

const mergeItem = (current, added) => {
  // Già comprato: serve solo la nuova quantità
  if (current.checked) return added
  return { ...current, quantity: (current.quantity || 0) + (added.quantity || 0) || null }
}

// Somma le quantità di ingredienti uguali, purché espresse nella stessa unità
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

export const toPlainText = (items, formatDose) =>
  items
    .filter((item) => !item.checked)
    .map((item) => `- ${[item.name, formatDose(item)].filter(Boolean).join(", ")}`)
    .join("\n")
