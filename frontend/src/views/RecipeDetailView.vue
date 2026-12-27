<template>
  <article v-if="recipe" class="recipe">
    <header class="intro">
      <div class="intro-text">
        <h1>{{ recipe.title }}</h1>
        <p v-if="recipe.description" class="lead">{{ recipe.description }}</p>
        <dl v-if="facts.length" class="facts">
          <div v-for="fact in facts" :key="fact.label">
            <dt>{{ fact.label }}</dt>
            <dd>{{ fact.value }}</dd>
          </div>
        </dl>
        <div v-if="labels.length" class="chips no-print">
          <router-link v-for="label in labels" :key="label.key" class="chip" :to="{ path: '/recipes', query: label.query }">{{ label.name }}</router-link>
        </div>
        <div class="chips no-print">
          <router-link class="btn btn-primary" :to="{ name: 'recipe-cook', params: { slug: recipe.slug }, query: cookQuery }">
            <AppIcon name="pot" /> {{ resumeStep ? `Riprendi dal passaggio ${resumeStep}` : "Inizia a cucinare" }}
          </router-link>
          <router-link class="btn" :to="`/recipes/${recipe.slug}/edit`"><AppIcon name="edit" /> Modifica</router-link>
          <button type="button" class="btn btn-icon" aria-label="Stampa" @click="print"><AppIcon name="print" /></button>
          <button type="button" class="btn btn-danger btn-icon" aria-label="Elimina la ricetta" :disabled="deleting" @click="remove"><AppIcon name="trash" /></button>
        </div>
        <p v-if="deleteError" class="notice notice-error" role="alert">{{ deleteError }}</p>
      </div>
      <div class="picture no-print"><RecipePicture :title="recipe.title" :url="recipe.image_url" /></div>
    </header>

    <div class="columns" :class="{ single: !recipe.ingredients.length }">
      <section v-if="recipe.ingredients.length" class="card ingredients">
        <h2>Ingredienti</h2>
        <ServingsStepper :model-value="servings" :base="recipe.servings" @update:model-value="changeServings" />
        <p class="hint no-print">Spunta quello che hai già in casa.</p>
        <ul>
          <li v-for="ingredient in recipe.ingredients" :key="ingredient.id">
            <label :class="{ owned: ownedIds.includes(ingredient.id) }">
              <input v-model="ownedIds" type="checkbox" class="no-print" :value="ingredient.id" />
              <span class="name">{{ ingredient.name }} <span v-if="ingredient.notes" class="hint">{{ ingredient.notes }}</span></span>
              <span class="dose">{{ formatDose(ingredient, factor) }}</span>
            </label>
          </li>
        </ul>
        <div v-if="added" class="notice notice-success added no-print" role="status">
          <span>{{ added.count === 1 ? "1 ingrediente aggiunto" : `${added.count} ingredienti aggiunti` }}. <router-link to="/shopping">Apri la lista</router-link></span>
          <button type="button" class="btn" @click="undoAdd">Annulla</button>
        </div>
        <button v-else type="button" class="btn no-print" :disabled="!toBuy.length" @click="addToShopping">
          <AppIcon name="basket" /> {{ toBuy.length ? `Aggiungi ${toBuy.length} alla spesa` : "Hai già tutto" }}
        </button>
      </section>

      <section class="preparation">
        <h2>Preparazione</h2>
        <ol>
          <li v-for="(step, index) in steps" :key="index">
            <span v-if="steps.length > 1" class="number" aria-hidden="true">{{ index + 1 }}</span>
            <p>{{ step }}</p>
          </li>
        </ol>
      </section>
    </div>
  </article>

  <RecipeUnavailable v-else-if="store.error" @retry="load" />
  <p v-else class="empty" role="status">Caricamento della ricetta…</p>
</template>

<script setup>
import { computed, onMounted, ref, watch } from "vue"
import { useRoute, useRouter } from "vue-router"
import AppIcon from "@/components/AppIcon.vue"
import RecipePicture from "@/components/RecipePicture.vue"
import RecipeUnavailable from "@/components/RecipeUnavailable.vue"
import ServingsStepper from "@/components/ServingsStepper.vue"
import { apiErrorMessage } from "@/lib/apiError.js"
import { formatDifficulty, formatDose, formatMinutes, totalMinutes } from "@/lib/format.js"
import { splitSteps } from "@/lib/instructions.js"
import { setPageTitle } from "@/lib/pageTitle.js"
import { useRecipesStore } from "@/stores/recipes.js"
import { useShoppingStore } from "@/stores/shopping.js"

const route = useRoute()
const router = useRouter()
const store = useRecipesStore()
const shopping = useShoppingStore()

const ownedIds = ref([])
// Finché non cambiano dosi o spunte il pulsante non torna: un secondo tocco raddoppierebbe tutto
const added = ref(null)
const deleting = ref(false)
const deleteError = ref("")

const recipe = computed(() => store.currentRecipe)
const servings = computed(() => Number(route.query.servings) || recipe.value?.servings || 1)
const factor = computed(() => servings.value / (recipe.value.servings || 1))
const resumeStep = computed(() => Number(route.query.step) || null)
const cookQuery = computed(() => ({ servings: route.query.servings, step: route.query.step }))
const steps = computed(() => splitSteps(recipe.value.instructions))
const toBuy = computed(() => recipe.value.ingredients.filter(({ id }) => !ownedIds.value.includes(id)))

const facts = computed(() => {
  const { prep_time: prep, cook_time: cook, difficulty } = recipe.value
  return [
    prep && { label: "Preparazione", value: formatMinutes(prep) },
    cook && { label: "Cottura", value: formatMinutes(cook) },
    prep && cook && { label: "In tutto", value: formatMinutes(totalMinutes(recipe.value)) },
    difficulty && { label: "Difficoltà", value: formatDifficulty(difficulty) },
  ].filter(Boolean)
})

const labels = computed(() => [
  ...recipe.value.categories.map(({ slug, name }) => ({ key: `category-${slug}`, name, query: { category: slug } })),
  ...recipe.value.tags.map(({ slug, name }) => ({ key: `tag-${slug}`, name: `#${name}`, query: { tag: slug } })),
])

const load = async () => {
  await store.fetchRecipe(route.params.slug)
  if (recipe.value) setPageTitle(recipe.value.title)
}

const addToShopping = () => {
  const previousItems = shopping.items
  shopping.add(toBuy.value, factor.value)
  added.value = { count: toBuy.value.length, previousItems }
}

const undoAdd = () => {
  shopping.replace(added.value.previousItems)
  added.value = null
}

// Le porzioni stanno nell'indirizzo, così la modalità cucina e il ritorno le conservano
const changeServings = (value) => {
  const isOriginal = value === (recipe.value.servings || 1)
  router.replace({ query: { ...route.query, servings: isOriginal ? undefined : value } })
}

const print = () => window.print()

const remove = async () => {
  if (!window.confirm(`Eliminare "${recipe.value.title}"? La ricetta non si potrà recuperare.`)) return
  deleting.value = true
  deleteError.value = ""
  try {
    await store.deleteRecipe(recipe.value.id)
    router.replace("/recipes")
  } catch (err) {
    deleteError.value = apiErrorMessage(err, "Non è stato possibile eliminare la ricetta. Riprova.")
  } finally {
    deleting.value = false
  }
}

watch([servings, ownedIds], () => { added.value = null })

onMounted(load)
</script>

<style scoped>
.intro { display: grid; grid-template-columns: 3fr 2fr; gap: 2rem; align-items: center; margin-bottom: 2rem; }
.intro-text { display: grid; gap: 1.1rem; }
.picture { aspect-ratio: 4 / 3; overflow: hidden; border-radius: var(--radius); }
.facts { display: flex; flex-wrap: wrap; gap: 0.5rem 2rem; }
.facts dt { color: var(--ink-soft); font-size: 0.85rem; }
.facts dd { font-family: var(--font-display); font-size: 1.15rem; font-weight: 700; }
.columns { display: grid; grid-template-columns: minmax(19rem, 2fr) 3fr; gap: 2rem; align-items: start; }
.columns.single { grid-template-columns: minmax(0, 70ch); }
.ingredients { display: grid; gap: 0.8rem; position: sticky; top: calc(var(--nav-height) + 1rem); }
.ingredients li { border-bottom: 1px solid var(--line); }
.ingredients li:last-child { border-bottom: none; }
.ingredients label { display: flex; align-items: center; gap: 0.75rem; min-height: 48px; padding: 0.35rem 0; cursor: pointer; }
.ingredients input { width: 1.3rem; height: 1.3rem; flex-shrink: 0; accent-color: var(--primary); }
.name { flex: 1; min-width: 0; overflow-wrap: anywhere; }
.name .hint { display: block; }
.dose { font-weight: 700; text-align: right; }
.owned { color: var(--ink-soft); text-decoration: line-through; }
.added { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem; }
.added a { color: inherit; }
.preparation ol { display: grid; gap: 1.4rem; margin-top: 1.1rem; }
.preparation li { display: flex; gap: 1rem; }
.preparation p { max-width: 62ch; font-size: 1.05rem; line-height: 1.65; white-space: pre-line; overflow-wrap: anywhere; }
.number { min-width: 1.6rem; color: var(--link); font-family: var(--font-display); font-size: 1.7rem; font-weight: 800; line-height: 1.05; }
@media (max-width: 860px) {
  .intro, .columns { grid-template-columns: minmax(0, 1fr); gap: 1.25rem; }
  .picture { grid-row: 1; aspect-ratio: 2 / 1; }
  .ingredients { position: static; }
}
@media print {
  .owned { color: inherit; text-decoration: none; }
  .intro, .columns { display: block; }
  .ingredients { position: static; margin: 1rem 0; }
  .preparation li { break-inside: avoid; }
}
</style>
