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

export const removeStored = (key) => {
  try {
    localStorage.removeItem(key)
  } catch (err) {
    console.warn(`Impossibile eliminare "${key}":`, err)
  }
}

// Avvisa quando un'altra scheda aperta modifica lo stesso dato
export const onStoredChange = (key, callback) => {
  window.addEventListener("storage", (event) => {
    if (event.key === key) callback()
  })
}
