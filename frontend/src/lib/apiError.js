export const apiErrorMessage = (error, fallback) => {
  const errors = error.response?.data?.errors
  if (errors) return [...new Set(Object.values(errors).flat())].join(" ")
  if (!error.response) return "Il server non risponde. Controlla la connessione e riprova."
  return fallback
}
