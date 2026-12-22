import { createRouter, createWebHistory } from "vue-router"
import HomeView from "@/views/HomeView.vue"

const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: "/", name: "home", component: HomeView },
    { path: "/recipes", name: "recipes", component: () => import("@/views/RecipeListView.vue") },
    { path: "/recipes/transfer", name: "recipe-transfer", component: () => import("@/views/RecipeTransferView.vue") },
    { path: "/recipes/new", name: "recipe-new", component: () => import("@/views/RecipeCreateView.vue") },
    { path: "/recipes/:slug/edit", name: "recipe-edit", component: () => import("@/views/RecipeCreateView.vue") },
    { path: "/recipes/:slug", name: "recipe-detail", component: () => import("@/views/RecipeDetailView.vue") },
    { path: "/search", name: "search", component: () => import("@/views/SearchResultsView.vue") },
    { path: "/search-by-ingredients", name: "search-by-ingredients", component: () => import("@/views/RecipeSearchByIngredientsView.vue") },
    { path: "/categories", name: "categories", component: () => import("@/views/CategoryRecipesView.vue") },
    // Fuori da /categories/ per non collidere con lo slug di una categoria
    { path: "/manage/categories", name: "category-manage", component: () => import("@/views/CategoryManageView.vue") },
    { path: "/categories/:slug", name: "category-recipes", component: () => import("@/views/CategoryRecipesView.vue") },
  ],
})

export default router
