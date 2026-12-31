<template>
  <section class="hero">
    <div class="hero-content">
      <h1>Cosa si cucina oggi?</h1>
      <form class="search" role="search" @submit.prevent="search">
        <label class="visually-hidden" for="home-search">Cerca una ricetta</label>
        <input id="home-search" v-model="query" class="field" type="search" placeholder="Es. carbonara" />
        <button type="submit" class="btn btn-primary"><AppIcon name="search" /> Cerca</button>
      </form>
      <div class="shortcuts">
        <router-link class="btn" to="/search-by-ingredients"><AppIcon name="pot" /> Parti da quello che hai</router-link>
        <button type="button" class="btn" :disabled="drawing" @click="openRandom"><AppIcon name="dice" /> Scegli per me</button>
      </div>
      <p v-if="drawError" class="notice notice-error" role="alert">{{ drawError }}</p>
    </div>
    <div class="hero-tiles" aria-hidden="true"><RecipeTile title="Ricette" /></div>
  </section>

  <nav v-if="usedCategories.length" class="chips categories" aria-label="Categorie">
    <router-link v-for="category in usedCategories" :key="category.id" class="chip" :to="{ path: '/recipes', query: { category: category.slug } }">
      {{ category.name }} <span class="hint">{{ category.recipes_count }}</span>
    </router-link>
  </nav>

  <section>
    <div class="page-head">
      <h2>Aggiunte di recente</h2>
      <router-link v-if="store.pagination.total > RECENT_COUNT" to="/recipes">Vedi tutte ({{ store.pagination.total }})</router-link>
    </div>
    <RecipeGrid :paginated="false" @retry="loadRecent">
      <template #empty>
        <div class="empty">
          <h2>Il ricettario è vuoto</h2>
          <p>Scrivi la prima ricetta, oppure importa quelle che hai già in un file.</p>
          <div class="chips">
            <router-link class="btn btn-primary" to="/recipes/new">Scrivi una ricetta</router-link>
            <router-link class="btn" to="/recipes/transfer">Importa da file</router-link>
          </div>
        </div>
      </template>
    </RecipeGrid>
  </section>
</template>

<script setup>
import { computed, onMounted, ref } from "vue"
import { useRouter } from "vue-router"
import AppIcon from "@/components/AppIcon.vue"
import RecipeGrid from "@/components/RecipeGrid.vue"
import RecipeTile from "@/components/RecipeTile.vue"
import { apiErrorMessage } from "@/lib/apiError.js"
import { useCategoriesStore } from "@/stores/categories.js"
import { useRecipesStore } from "@/stores/recipes.js"

const RECENT_COUNT = 8

const router = useRouter()
const store = useRecipesStore()
const categoriesStore = useCategoriesStore()
const query = ref("")
const drawing = ref(false)
const drawError = ref("")

const usedCategories = computed(() => categoriesStore.categories.filter((category) => category.recipes_count))

const loadRecent = () => store.openList({ per_page: RECENT_COUNT })

const search = () => {
  const text = query.value.trim()
  router.push({ path: "/recipes", query: text ? { q: text } : {} })
}

const openRandom = async () => {
  drawing.value = true
  drawError.value = ""
  try {
    const slug = await store.fetchRandomSlug()
    if (slug) router.push(`/recipes/${slug}`)
    else drawError.value = "Non c'è ancora nessuna ricetta tra cui scegliere."
  } catch (err) {
    drawError.value = apiErrorMessage(err, "Non è stato possibile scegliere una ricetta. Riprova.")
  } finally {
    drawing.value = false
  }
}

onMounted(() => {
  loadRecent()
  categoriesStore.fetchCategories()
})
</script>

<style scoped>
.hero { display: grid; grid-template-columns: 3fr 2fr; margin-bottom: 1.25rem; overflow: hidden; border: 1px solid var(--line); border-radius: var(--radius); background: var(--surface); }
.hero-content { display: grid; gap: 1.1rem; align-content: center; padding: clamp(1.5rem, 4vw, 3.25rem) clamp(1.1rem, 4vw, 3rem); }
.hero h1 { font-size: clamp(2rem, 1.2rem + 3.6vw, 3.5rem); font-weight: 800; }
.hero-tiles { min-height: 100%; position: relative; }
.hero-tiles :deep(svg) { position: absolute; inset: 0; }
.search { display: flex; gap: 0.5rem; }
.shortcuts { display: flex; flex-wrap: wrap; gap: 0.5rem; }
.categories { margin-bottom: 2.25rem; }
@media (max-width: 760px) {
  .search .icon { display: none; }
  .hero { grid-template-columns: 1fr; }
  .hero-tiles { display: none; }
  .hero-content { padding: 1.25rem 1.1rem; }
  .categories { flex-wrap: nowrap; margin: 0 -1rem 1.5rem; padding: 3px 1rem; overflow-x: auto; }
  .categories .chip { flex-shrink: 0; }
}
</style>
