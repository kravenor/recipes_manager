<template>
  <div class="page-head">
    <h1>{{ heading }}</h1>
    <p v-if="!store.loading && !store.error" class="hint" role="status">{{ formatRecipeCount(store.pagination.total) }}</p>
  </div>

  <form class="filters" role="search" @submit.prevent="applyFilters({ q: searchText.trim() })">
    <div class="search">
      <label class="visually-hidden" for="recipe-search">Cerca una ricetta</label>
      <input id="recipe-search" v-model="searchText" class="field" type="search" placeholder="Es. carbonara" />
      <button type="submit" class="btn btn-primary"><AppIcon name="search" /> Cerca</button>
    </div>
    <button type="button" class="btn filters-toggle" :aria-expanded="showFilters" aria-controls="recipe-filters" @click="showFilters = !showFilters">
      Filtri e ordine{{ activeFilterCount ? ` (${activeFilterCount})` : "" }}
    </button>
    <div id="recipe-filters" class="selects" :class="{ open: showFilters }">
      <label v-for="select in selects" :key="select.name">
        <span class="hint">{{ select.label }}</span>
        <select class="field" :value="filters[select.name] || ''" @change="applyFilters({ [select.name]: $event.target.value })">
          <option value="">{{ select.emptyLabel }}</option>
          <option v-for="option in select.options" :key="option.value" :value="option.value">{{ option.label }}</option>
        </select>
      </label>
    </div>
    <button v-if="hasFilters" type="button" class="btn" @click="clearFilters"><AppIcon name="close" /> Togli i filtri</button>
  </form>

  <RecipeGrid @page="goToPage" @retry="load()">
    <template #empty>
      <div class="empty">
        <template v-if="hasFilters">
          <h2>Nessuna ricetta corrisponde</h2>
          <p>Prova con meno filtri o con una parola diversa.</p>
          <button type="button" class="btn btn-primary" @click="clearFilters">Mostra tutte le ricette</button>
        </template>
        <template v-else>
          <h2>Il ricettario è vuoto</h2>
          <router-link class="btn btn-primary" to="/recipes/new">Scrivi la prima ricetta</router-link>
        </template>
      </div>
    </template>
  </RecipeGrid>
</template>

<script setup>
import { computed, onMounted, ref, watch } from "vue"
import { useRoute, useRouter } from "vue-router"
import AppIcon from "@/components/AppIcon.vue"
import RecipeGrid from "@/components/RecipeGrid.vue"
import { DIFFICULTIES, formatRecipeCount } from "@/lib/format.js"
import { useCategoriesStore } from "@/stores/categories.js"
import { useRecipesStore } from "@/stores/recipes.js"
import { useTagsStore } from "@/stores/tags.js"

const FILTER_NAMES = ["q", "category", "tag", "difficulty", "max_time", "sort"]
const MAX_TIMES = [
  { value: "15", label: "Fino a 15 min" },
  { value: "30", label: "Fino a 30 min" },
  { value: "60", label: "Fino a 1 ora" },
  { value: "120", label: "Fino a 2 ore" },
]
const SORTS = [
  { value: "newest", label: "Più recenti" },
  { value: "title", label: "Titolo, A-Z" },
  { value: "quickest", label: "Più veloci" },
]

const route = useRoute()
const router = useRouter()
const store = useRecipesStore()
const categoriesStore = useCategoriesStore()
const tagsStore = useTagsStore()

// I filtri vivono nell'indirizzo: il tasto Indietro e i link condivisi li conservano
const filters = computed(() =>
  Object.fromEntries(FILTER_NAMES.filter((name) => route.query[name]).map((name) => [name, route.query[name]])))
const hasFilters = computed(() => FILTER_NAMES.some((name) => name !== "sort" && filters.value[name]))
const searchText = ref("")
// Solo su telefono: altrove i filtri sono sempre visibili
const showFilters = ref(false)
const activeFilterCount = computed(() => Object.keys(filters.value).filter((name) => name !== "q").length)

const toOptions = (records) => records.map(({ slug, name }) => ({ value: slug, label: name }))

const selects = computed(() => [
  { name: "category", label: "Categoria", emptyLabel: "Tutte", options: toOptions(categoriesStore.categories) },
  { name: "tag", label: "Tag", emptyLabel: "Tutti", options: toOptions(tagsStore.tags) },
  { name: "difficulty", label: "Difficoltà", emptyLabel: "Qualsiasi", options: DIFFICULTIES },
  { name: "max_time", label: "Tempo totale", emptyLabel: "Qualsiasi", options: MAX_TIMES },
  filters.value.q
    ? { name: "sort", label: "Ordine", emptyLabel: "Pertinenza", options: SORTS }
    : { name: "sort", label: "Ordine", emptyLabel: "Più recenti", options: SORTS.slice(1) },
])

const heading = computed(() => {
  if (filters.value.q) return `Risultati per “${filters.value.q}”`
  const category = categoriesStore.categories.find(({ slug }) => slug === filters.value.category)
  return category?.name || "Tutte le ricette"
})

const listParams = () => ({ ...filters.value, page: route.query.page })

const load = async (fetchList = store.fetchRecipes) => {
  searchText.value = filters.value.q || ""
  await fetchList(listParams())
  // Per esempio dopo aver eliminato l'unica ricetta dell'ultima pagina
  const lastPage = store.pagination.last_page
  if (Number(route.query.page) > lastPage && route.name === "recipes") {
    router.replace({ query: { ...filters.value, page: lastPage > 1 ? lastPage : undefined } })
  }
}

const applyFilters = (changes) => {
  const query = Object.fromEntries(Object.entries({ ...filters.value, ...changes }).filter(([, value]) => value))
  router.push({ query })
}

const clearFilters = () => router.push({ query: {} })

const goToPage = (page) => {
  router.push({ query: { ...filters.value, page } })
  window.scrollTo({ top: 0, behavior: "smooth" })
}

onMounted(() => {
  load(store.openList)
  categoriesStore.fetchCategories()
  tagsStore.fetchTags()
})

watch(() => route.query, () => {
  if (route.name === "recipes") load()
})
</script>

<style scoped>
.filters { display: grid; gap: 0.9rem; margin-bottom: 1.75rem; }
.filters > .btn { justify-self: start; }
.search { display: flex; gap: 0.5rem; }
.selects { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 0.75rem; }
@media (min-width: 761px) {
  .filters-toggle { display: none; }
}
@media (max-width: 760px) {
  .search .icon { display: none; }
  .selects { grid-template-columns: 1fr 1fr; }
  .selects:not(.open) { display: none; }
}
</style>
