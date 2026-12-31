const APP_NAME = "Ricette"

export const setPageTitle = (title) => {
  document.title = title ? `${title} · ${APP_NAME}` : APP_NAME
}
