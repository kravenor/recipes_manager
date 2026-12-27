import { createRouter, createWebHistory } from "vue-router"
import HomeView from "@/views/HomeView.vue"

const APP_NAME = "Ricette"

const router = createRouter({
  history: createWebHistory(),
  // Cambiando solo i filtri la pagina non salta in cima
  scrollBehavior: (to, from, savedPosition) => savedPosition || (to.path === from.path ? false : { top: 0 }),
  routes: [
    { path: "/", name: "home", component: HomeView },
    { path: "/recipes", name: "recipes", component: () => import("@/views/RecipeListView.vue"), meta: { title: "Tutte le ricette" } },
    { path: "/recipes/transfer", name: "recipe-transfer", component: () => import("@/views/RecipeTransferView.vue"), meta: { title: "Esporta e importa" } },
    { path: "/recipes/new", name: "recipe-new", component: () => import("@/views/RecipeCreateView.vue"), meta: { title: "Nuova ricetta" } },
    { path: "/recipes/:slug/edit", name: "recipe-edit", component: () => import("@/views/RecipeCreateView.vue"), meta: { title: "Modifica ricetta" } },
    { path: "/recipes/:slug/cook", name: "recipe-cook", component: () => import("@/views/RecipeCookView.vue"), meta: { immersive: true } },
    { path: "/recipes/:slug", name: "recipe-detail", component: () => import("@/views/RecipeDetailView.vue") },
    { path: "/search-by-ingredients", name: "search-by-ingredients", component: () => import("@/views/RecipeSearchByIngredientsView.vue"), meta: { title: "Cosa cucino" } },
    { path: "/shopping", name: "shopping", component: () => import("@/views/ShoppingListView.vue"), meta: { title: "Lista della spesa" } },
    { path: "/manage/categories", name: "category-manage", component: () => import("@/views/CategoryManageView.vue"), meta: { title: "Gestione categorie" } },
    // Ricerca e categorie sono filtri dell'elenco: i vecchi indirizzi continuano a funzionare
    { path: "/search", redirect: (to) => ({ path: "/recipes", query: { q: to.query.q } }) },
    { path: "/categories", redirect: "/recipes" },
    { path: "/categories/:slug", redirect: (to) => ({ path: "/recipes", query: { category: to.params.slug } }) },
    { path: "/:path(.*)*", name: "not-found", component: () => import("@/views/NotFoundView.vue"), meta: { title: "Pagina non trovata" } },
  ],
})

export const setPageTitle = (title) => {
  document.title = title ? `${title} · ${APP_NAME}` : APP_NAME
}

router.afterEach((to) => setPageTitle(to.meta.title))

export default router
