export const normalizeName = (name) =>
  name.normalize("NFD").replace(/\p{M}/gu, "").trim().toLowerCase()

// Stesso criterio del backend: "pomodoro" trova anche "pomodoro ciliegino"
export const isAvailable = (ingredient, availableNames) =>
  availableNames.some((name) => normalizeName(ingredient.name).includes(normalizeName(name)))

export const missingIngredients = (recipe, availableNames) =>
  (recipe.ingredients || []).filter((ingredient) => !isAvailable(ingredient, availableNames))
