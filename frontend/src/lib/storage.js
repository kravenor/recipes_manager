// localStorage può mancare o essere pieno (navigazione privata): l'app funziona comunque, senza ricordare
export const loadJson = (key, fallback) => {
  try {
    return JSON.parse(localStorage.getItem(key)) ?? fallback
  } catch {
    return fallback
  }
}

export const saveJson = (key, value) => {
  try {
    localStorage.setItem(key, JSON.stringify(value))
  } catch (err) {
    console.warn(`Impossibile salvare "${key}":`, err)
  }
}
