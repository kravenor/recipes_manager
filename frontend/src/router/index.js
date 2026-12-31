import { createRouter, createWebHistory } from "vue-router"
import { setPageTitle } from "@/lib/pageTitle.js"
// Importate subito, non al primo uso: pesano pochi kB, e così i pulsanti rispondono anche se la rete
// cade o se viene pubblicata una nuova versione mentre il tablet ha ancora aperta la vecchia
import CategoryManageView from "@/views/CategoryManageView.vue"
import HomeView from "@/views/HomeView.vue"
import NotFoundView from "@/views/NotFoundView.vue"
import RecipeCookView from "@/views/RecipeCookView.vue"
import RecipeCreateView from "@/views/RecipeCreateView.vue"
import RecipeDetailView from "@/views/RecipeDetailView.vue"
import RecipeListView from "@/views/RecipeListView.vue"
import RecipeSearchByIngredientsView from "@/views/RecipeSearchByIngredientsView.vue"
import RecipeTransferView from "@/views/RecipeTransferView.vue"
import ShoppingListView from "@/views/ShoppingListView.vue"

const router = createRouter({
  history: createWebHistory(),
  // Cambiando solo i filtri la pagina non salta in cima
  scrollBehavior: (to, from, savedPosition) => savedPosition || (to.path === from.path ? false : { top: 0 }),
  routes: [
    { path: "/", name: "home", component: HomeView },
    { path: "/recipes", name: "recipes", component: RecipeListView, meta: { title: "Tutte le ricette" } },
    { path: "/recipes/transfer", name: "recipe-transfer", component: RecipeTransferView, meta: { title: "Esporta e importa" } },
    { path: "/recipes/new", name: "recipe-new", component: RecipeCreateView, meta: { title: "Nuova ricetta" } },
    { path: "/recipes/:slug/edit", name: "recipe-edit", component: RecipeCreateView, meta: { title: "Modifica ricetta" } },
    { path: "/recipes/:slug/cook", name: "recipe-cook", component: RecipeCookView, meta: { immersive: true } },
    { path: "/recipes/:slug", name: "recipe-detail", component: RecipeDetailView },
    { path: "/search-by-ingredients", name: "search-by-ingredients", component: RecipeSearchByIngredientsView, meta: { title: "Cosa cucino" } },
    { path: "/shopping", name: "shopping", component: ShoppingListView, meta: { title: "Lista della spesa" } },
    { path: "/manage/categories", name: "category-manage", component: CategoryManageView, meta: { title: "Gestione categorie" } },
    // Ricerca e categorie sono filtri dell'elenco: i vecchi indirizzi continuano a funzionare
    { path: "/search", redirect: (to) => ({ path: "/recipes", query: { q: to.query.q } }) },
    { path: "/categories", redirect: "/recipes" },
    { path: "/categories/:slug", redirect: (to) => ({ path: "/recipes", query: { category: to.params.slug } }) },
    { path: "/:path(.*)*", name: "not-found", component: NotFoundView, meta: { title: "Pagina non trovata" } },
  ],
})

router.afterEach((to) => setPageTitle(to.meta.title))

export default router
