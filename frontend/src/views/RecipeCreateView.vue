<template>
  <RecipeUnavailable v-if="isEditing && store.error" @retry="load" />
  <p v-else-if="!isReady" class="empty" role="status">Caricamento della ricetta…</p>
  <div v-else class="page-narrow">
    <div class="page-head"><h1>{{ isEditing ? "Modifica ricetta" : "Nuova ricetta" }}</h1></div>
    <div v-if="draftRestored" class="notice draft" role="status">
      <span>Hai ritrovato quello che stavi scrivendo l'ultima volta.</span>
      <button type="button" class="btn" @click="discardDraft">Ricomincia da capo</button>
    </div>

    <form class="recipe-form" @submit.prevent="submit">
      <section class="card">
        <div>
          <label class="label" for="title">Titolo *</label>
          <input id="title" v-model="form.title" class="field" type="text" required maxlength="255" placeholder="Es. Pasta al pomodoro" />
        </div>
        <div>
          <label class="label" for="description">Descrizione</label>
          <textarea id="description" v-model="form.description" class="field" rows="2" placeholder="Una riga per ricordarti com'è"></textarea>
        </div>
        <div class="numbers">
          <div v-for="field in NUMBER_FIELDS" :key="field.name">
            <label class="label" :for="field.name">{{ field.label }}</label>
            <input :id="field.name" v-model.number="form[field.name]" class="field" type="number" inputmode="numeric" :min="field.min" :placeholder="field.placeholder" />
          </div>
          <div>
            <label class="label" for="difficulty">Difficoltà</label>
            <select id="difficulty" v-model="form.difficulty" class="field">
              <option value="">Non indicata</option>
              <option v-for="option in DIFFICULTIES" :key="option.value" :value="option.value">{{ option.label }}</option>
            </select>
          </div>
        </div>
      </section>

      <section class="card">
        <IngredientSelector v-model="form.ingredients" />
      </section>

      <section class="card">
        <div>
          <label class="label" for="instructions">Preparazione *</label>
          <textarea
            id="instructions"
            v-model="form.instructions"
            class="field"
            rows="10"
            required
            aria-describedby="instructions-hint"
            placeholder="Porta a bollore l'acqua e sala.&#10;&#10;Cuoci la pasta per 10 minuti."
          ></textarea>
          <p id="instructions-hint" class="hint">
            Lascia una riga vuota tra un passaggio e l'altro. Le durate, come “10 minuti”, in modalità cucina diventano timer.
            <strong v-if="stepCount">{{ stepCount === 1 ? "1 passaggio" : `${stepCount} passaggi` }}.</strong>
          </p>
        </div>
      </section>

      <section class="card">
        <fieldset v-if="categoriesStore.categories.length">
          <legend class="label">Categorie</legend>
          <div class="chips">
            <button
              v-for="category in categoriesStore.categories"
              :key="category.id"
              type="button"
              class="chip"
              :aria-pressed="form.category_ids.includes(category.id)"
              @click="toggleCategory(category.id)"
            >
              {{ category.name }}
            </button>
          </div>
        </fieldset>
        <TagInput v-model="form.tags" :suggestions="tagsStore.tags.map((tag) => tag.name)" />
        <div>
          <label class="label" for="image_url">Indirizzo della foto</label>
          <input id="image_url" v-model.trim="form.image_url" class="field" type="url" maxlength="255" placeholder="https://…" aria-describedby="image-hint" />
          <p id="image-hint" class="hint">Senza foto la ricetta avrà la sua piastrella, disegnata a partire dal titolo.</p>
        </div>
        <div class="preview"><RecipePicture :title="form.title || 'Nuova ricetta'" :url="form.image_url || null" /></div>
      </section>

      <p v-if="error" class="notice notice-error" role="alert">{{ error }}</p>
      <div class="form-actions">
        <button type="button" class="btn" @click="cancel">Annulla</button>
        <button type="submit" class="btn btn-primary" :disabled="saving">{{ saving ? "Salvataggio…" : "Salva ricetta" }}</button>
      </div>
    </form>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue"
import { onBeforeRouteLeave, useRoute, useRouter } from "vue-router"
import IngredientSelector from "@/components/IngredientSelector.vue"
import RecipePicture from "@/components/RecipePicture.vue"
import RecipeUnavailable from "@/components/RecipeUnavailable.vue"
import TagInput from "@/components/TagInput.vue"
import { apiErrorMessage } from "@/lib/apiError.js"
import { DIFFICULTIES, parseQuantity, quantityToText } from "@/lib/format.js"
import { splitSteps } from "@/lib/instructions.js"
import { loadJson, removeStored, saveJson } from "@/lib/storage.js"
import { useCategoriesStore } from "@/stores/categories.js"
import { useIngredientsStore } from "@/stores/ingredients.js"
import { useRecipesStore } from "@/stores/recipes.js"
import { useTagsStore } from "@/stores/tags.js"

const NUMBER_FIELDS = [
  { name: "servings", label: "Porzioni", min: 1, placeholder: "4" },
  { name: "prep_time", label: "Preparazione (min)", min: 0, placeholder: "15" },
  { name: "cook_time", label: "Cottura (min)", min: 0, placeholder: "20" },
]

const route = useRoute()
const router = useRouter()
const store = useRecipesStore()
const ingredientsStore = useIngredientsStore()
const categoriesStore = useCategoriesStore()
const tagsStore = useTagsStore()

const toForm = (recipe) => ({
  title: recipe?.title || "",
  description: recipe?.description || "",
  instructions: recipe?.instructions || "",
  prep_time: recipe?.prep_time ?? null,
  cook_time: recipe?.cook_time ?? null,
  servings: recipe?.servings ?? null,
  difficulty: recipe?.difficulty || "",
  image_url: recipe?.image_url || "",
  category_ids: (recipe?.categories || []).map(({ id }) => id),
  tags: (recipe?.tags || []).map(({ name }) => name),
  ingredients: (recipe?.ingredients || []).map(({ id, name, quantity, unit, notes, category }) => ({
    id,
    name,
    quantity: quantityToText(quantity),
    unit: unit || "",
    notes: notes || "",
    category: category || "",
    hasDepartment: Boolean(category),
  })),
})

const isEditing = Boolean(route.params.slug)
const recipeId = ref(null)
const form = ref(toForm(null))
const savedForm = ref(JSON.stringify(form.value))
const saving = ref(false)
const error = ref("")
const draftRestored = ref(false)
const draftKey = `ricette.draft.${route.params.slug || "new"}`

const isReady = computed(() => !isEditing || recipeId.value !== null)
const stepCount = computed(() => splitSteps(form.value.instructions).length)
const hasUnsavedChanges = () => JSON.stringify(form.value) !== savedForm.value

const load = async () => {
  await store.fetchRecipe(route.params.slug)
  const recipe = store.currentRecipe
  if (!recipe) return
  form.value = toForm(recipe)
  savedForm.value = JSON.stringify(form.value)
  recipeId.value = recipe.id
  restoreDraft()
}

// Telefoni e tablet chiudono le schede in secondo piano senza preavviso: la bozza sopravvive
const restoreDraft = () => {
  const draft = loadJson(draftKey, null)
  // Se nel frattempo la ricetta è cambiata, la bozza cancellerebbe le modifiche più recenti
  if (!draft || draft.basedOn !== savedForm.value) return
  form.value = draft.form
  draftRestored.value = true
}

const discardDraft = () => {
  removeStored(draftKey)
  form.value = JSON.parse(savedForm.value)
  draftRestored.value = false
}

const storeDraft = () => {
  if (!isReady.value) return
  if (hasUnsavedChanges()) saveJson(draftKey, { form: form.value, basedOn: savedForm.value })
  else removeStored(draftKey)
}

const cancel = () => {
  // Aprendo la pagina da un link non c'è un "indietro" dentro l'app
  if (window.history.state?.back) router.back()
  else router.push(isEditing ? `/recipes/${route.params.slug}` : "/recipes")
}

const toggleCategory = (id) => {
  const selected = form.value.category_ids
  form.value.category_ids = selected.includes(id) ? selected.filter((selectedId) => selectedId !== id) : [...selected, id]
}

// Da creare, oppure già noto ma ancora senza reparto
const mustSaveIngredient = ({ id, category, hasDepartment }) =>
  String(id).startsWith("local-") || (category && !hasDepartment)

const toIngredientPayload = async (ingredient) => {
  const { id } = mustSaveIngredient(ingredient)
    ? await ingredientsStore.findOrCreateIngredient(ingredient.name, ingredient.category || null)
    : ingredient
  return { id, quantity: parseQuantity(ingredient.quantity), unit: ingredient.unit || null, notes: ingredient.notes || null }
}

const submit = async () => {
  error.value = ""
  const invalid = form.value.ingredients.find(({ quantity }) => Number.isNaN(parseQuantity(quantity)))
  if (invalid) {
    error.value = `Controlla la quantità di “${invalid.name}”: deve essere un numero.`
    return
  }
  saving.value = true
  try {
    const ingredients = await Promise.all(form.value.ingredients.map(toIngredientPayload))
    const payload = { ...form.value, ingredients }
    const saved = isEditing ? await store.updateRecipe(recipeId.value, payload) : await store.createRecipe(payload)
    savedForm.value = JSON.stringify(form.value)
    removeStored(draftKey)
    router.replace(`/recipes/${saved.slug}`)
  } catch (err) {
    error.value = apiErrorMessage(err, "Non è stato possibile salvare la ricetta. Riprova.")
  } finally {
    saving.value = false
  }
}

const warnBeforeUnload = (event) => {
  if (hasUnsavedChanges()) event.preventDefault()
}

onBeforeRouteLeave(() => {
  if (!hasUnsavedChanges()) return true
  if (!window.confirm("Uscire senza salvare le modifiche?")) return false
  savedForm.value = JSON.stringify(form.value)
  removeStored(draftKey)
  return true
})

watch(form, storeDraft, { deep: true })

onMounted(() => {
  if (isEditing) load()
  else restoreDraft()
  categoriesStore.fetchCategories()
  tagsStore.fetchTags()
  window.addEventListener("beforeunload", warnBeforeUnload)
})
onBeforeUnmount(() => window.removeEventListener("beforeunload", warnBeforeUnload))
</script>

<style scoped>
.recipe-form { display: grid; gap: 1.25rem; }
.card { display: grid; gap: 1.25rem; }
.numbers { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem; align-items: end; }
fieldset { min-width: 0; border: none; }
.preview { width: 12rem; aspect-ratio: 3 / 2; overflow: hidden; border-radius: var(--radius-small); }
.draft { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; margin-bottom: 1.25rem; }
.form-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 0.75rem; }
</style>
