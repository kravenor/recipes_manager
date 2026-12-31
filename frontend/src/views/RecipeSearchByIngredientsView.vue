<template>
  <div class="page-head">
    <div>
      <h1>Cosa cucino con quello che ho?</h1>
      <p class="lead">Aggiungi gli ingredienti che hai in casa: le ricette compaiono subito.</p>
    </div>
  </div>

  <section class="card search-panel">
    <IngredientSelector names-only label="Ingredienti che hai" :model-value="ingredients" @update:model-value="setIngredients" />
    <div v-if="names.length" class="options">
      <div class="chips" role="group" aria-label="Quali ricette mostrare">
        <button v-for="mode in MODES" :key="mode.value" type="button" class="chip" :aria-pressed="match === mode.value" @click="updateQuery({ match: mode.value })">
          {{ mode.label }}
        </button>
      </div>
      <label class="category">
        <span class="hint">Categoria</span>
        <select class="field" :value="route.query.category || ''" @change="updateQuery({ category: $event.target.value })">
          <option value="">Tutte</option>
          <option v-for="category in categoriesStore.categories" :key="category.id" :value="category.slug">{{ category.name }}</option>
        </select>
      </label>
    </div>
  </section>

  <RecipeGrid v-if="names.length" @page="goToPage" @retry="load()">
    <template #card="{ recipe }">
      <p v-if="missing(recipe).length" class="missing">
        <strong>{{ missing(recipe).length === 1 ? "Ti manca" : `Ti mancano ${missing(recipe).length}` }}:</strong> {{ missingSummary(recipe) }}
      </p>
      <p v-else class="complete"><AppIcon name="check" /> Hai tutto</p>
    </template>
    <template #empty>
      <div class="empty">
        <h2>Nessuna ricetta con questi ingredienti</h2>
        <p v-if="match === 'all'">Nessuna li usa tutti insieme. Guarda quelle che ne usano almeno uno.</p>
        <p v-else>Prova ad aggiungerne altri.</p>
        <button v-if="match === 'all'" type="button" class="btn btn-primary" @click="updateQuery({ match: 'any' })">Mostra le più vicine</button>
      </div>
    </template>
  </RecipeGrid>
</template>

<script setup>
import { computed, onMounted, watch } from "vue"
import { useRoute, useRouter } from "vue-router"
import AppIcon from "@/components/AppIcon.vue"
import IngredientSelector from "@/components/IngredientSelector.vue"
import RecipeGrid from "@/components/RecipeGrid.vue"
import { useCategoriesStore } from "@/stores/categories.js"
import { useRecipesStore } from "@/stores/recipes.js"

const MODES = [
  { value: "any", label: "Prima quelle a cui manca meno" },
  { value: "all", label: "Solo quelle che li usano tutti" },
]
const MISSING_SHOWN = 4

const route = useRoute()
const router = useRouter()
const store = useRecipesStore()
const categoriesStore = useCategoriesStore()

// Gli ingredienti vivono nell'indirizzo: tornando da una ricetta la ricerca è ancora lì
const names = computed(() => [route.query.i || []].flat())
const ingredients = computed(() => names.value.map((name) => ({ id: name, name })))
const match = computed(() => (route.query.match === "all" ? "all" : "any"))

const missing = (recipe) => recipe.missing_ingredients || []

const missingSummary = (recipe) => {
  const missingNames = missing(recipe)
  const shown = missingNames.slice(0, MISSING_SHOWN).join(", ")
  return missingNames.length > MISSING_SHOWN ? `${shown}…` : shown
}

const load = async (fetchList = store.fetchRecipes) => {
  if (!names.value.length) return
  await fetchList({
    ingredients: names.value,
    match: match.value,
    category: route.query.category,
    page: route.query.page,
  })
  const lastPage = store.pagination.last_page
  if (Number(route.query.page) > lastPage && route.name === "search-by-ingredients") goToPage(lastPage)
}

const updateQuery = (changes) => {
  const query = { ...route.query, page: undefined, ...changes }
  router.replace({ query: Object.fromEntries(Object.entries(query).filter(([, value]) => value?.length)) })
}

const setIngredients = (selected) => updateQuery({ i: selected.map(({ name }) => name) })

const goToPage = (page) => {
  updateQuery({ page: String(page) })
  window.scrollTo({ top: 0, behavior: "smooth" })
}

onMounted(() => {
  load(store.openList)
  categoriesStore.fetchCategories()
})

watch(() => route.query, () => {
  if (route.name === "search-by-ingredients") load()
})
</script>

<style scoped>
.search-panel { display: grid; gap: 1.1rem; margin-bottom: 1.75rem; }
.options { display: flex; flex-wrap: wrap; gap: 1rem; align-items: end; justify-content: space-between; }
.category { min-width: 12rem; }
.missing { font-size: 0.9rem; }
.complete { display: flex; align-items: center; gap: 0.35rem; color: var(--leaf); font-weight: 700; }
</style>
