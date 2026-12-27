export const normalizeName = (name) =>
  name.normalize("NFD").replace(/\p{M}/gu, "").trim().toLowerCase()

export const DEPARTMENTS = [
  "Frutta e verdura", "Latticini e uova", "Carne e salumi", "Pesce", "Pane e forno",
  "Dispensa", "Spezie e condimenti", "Surgelati", "Bevande",
]
