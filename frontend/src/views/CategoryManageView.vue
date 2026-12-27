<template>
  <div class="page-narrow">
    <div class="page-head">
      <h1>Gestione categorie</h1>
      <router-link to="/recipes">Vedi le ricette</router-link>
    </div>

    <form class="card category-form" @submit.prevent="submit">
      <h2>{{ editingId ? "Modifica categoria" : "Nuova categoria" }}</h2>
      <div class="form-group">
        <label class="label" for="name">Nome *</label>
        <input
          id="name"
          ref="nameInput"
          v-model="form.name"
          class="field"
          type="text"
          required
          maxlength="255"
          placeholder="Es. Piatti unici"
        />
      </div>
      <div class="form-group">
        <label class="label" for="description">Descrizione</label>
        <input id="description" v-model="form.description" class="field" type="text" maxlength="1000" />
      </div>

      <div v-if="formError" class="notice notice-error" role="alert">{{ formError }}</div>

      <div class="form-actions">
        <button v-if="editingId" type="button" class="btn" :disabled="saving" @click="resetForm">
          Annulla
        </button>
        <button type="submit" class="btn btn-primary" :disabled="saving">
          {{ saving ? "Salvataggio..." : editingId ? "Salva modifiche" : "Aggiungi categoria" }}
        </button>
      </div>
    </form>

    <div v-if="listError" class="notice notice-error" role="alert">{{ listError }}</div>

    <p v-if="store.loading" class="status">Caricamento...</p>
    <div v-else-if="store.error" class="notice notice-error" role="alert">
      Impossibile caricare le categorie.
      <button type="button" class="btn" @click="store.fetchCategories()">Riprova</button>
    </div>
    <p v-else-if="store.categories.length === 0" class="status">
      Nessuna categoria: aggiungi la prima dal modulo qui sopra.
    </p>
    <ul v-else class="card category-list">
      <li v-for="cat in store.categories" :key="cat.id" :class="{ editing: cat.id === editingId }">
        <div class="category-info">
          <router-link :to="{ path: '/recipes', query: { category: cat.slug } }">{{ cat.name }}</router-link>
          <span class="count">{{ formatRecipeCount(cat.recipes_count) }}</span>
          <p v-if="cat.description">{{ cat.description }}</p>
        </div>
        <div class="category-actions">
          <button
            type="button"
            class="btn"
            :disabled="busy"
            :aria-label="`Modifica ${cat.name}`"
            @click="edit(cat)"
          >
            Modifica
          </button>
          <button
            type="button"
            class="btn btn-danger"
            :disabled="busy"
            :aria-label="`Elimina ${cat.name}`"
            @click="remove(cat)"
          >
            {{ deletingId === cat.id ? "Eliminazione..." : "Elimina" }}
          </button>
        </div>
      </li>
    </ul>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from "vue"
import { apiErrorMessage } from "@/lib/apiError.js"
import { formatRecipeCount } from "@/lib/format.js"
import { useCategoriesStore } from "@/stores/categories.js"

const store = useCategoriesStore()

const form = ref({ name: "", description: "" })
const nameInput = ref(null)
const editingId = ref(null)
const deletingId = ref(null)
const saving = ref(false)
const formError = ref("")
const listError = ref("")

const busy = computed(() => saving.value || deletingId.value !== null)

const resetForm = () => {
  editingId.value = null
  form.value = { name: "", description: "" }
  formError.value = ""
}

const edit = (cat) => {
  editingId.value = cat.id
  form.value = { name: cat.name, description: cat.description || "" }
  formError.value = ""
  // Il focus riporta anche il modulo in vista quando la lista è lunga
  nameInput.value.focus()
}

const submit = async () => {
  saving.value = true
  formError.value = ""
  try {
    if (editingId.value) {
      await store.updateCategory(editingId.value, form.value)
    } else {
      await store.createCategory(form.value)
    }
    resetForm()
  } catch (err) {
    formError.value = apiErrorMessage(err, "Errore durante il salvataggio. Riprova.")
  } finally {
    saving.value = false
  }
}

const remove = async (cat) => {
  const consequence = cat.recipes_count
    ? ` Verrà tolta da ${formatRecipeCount(cat.recipes_count)}, senza eliminare alcuna ricetta.`
    : ""
  if (!window.confirm(`Eliminare la categoria "${cat.name}"?${consequence}`)) return

  deletingId.value = cat.id
  listError.value = ""
  try {
    await store.deleteCategory(cat.id)
    if (editingId.value === cat.id) resetForm()
  } catch {
    listError.value = `Non è stato possibile eliminare "${cat.name}". Riprova.`
  } finally {
    deletingId.value = null
  }
}

onMounted(() => store.fetchCategories())
</script>

<style scoped>
h2 { margin-bottom: 1rem; }
.category-form { margin-bottom: 1.5rem; }
.form-group { margin-bottom: 1rem; }
.notice { margin-bottom: 1rem; }
.form-actions, .category-actions { display: flex; gap: 0.5rem; justify-content: flex-end; }
.category-list { padding: 0; overflow: hidden; }
.category-list li { display: flex; flex-wrap: wrap; gap: 0.75rem 1rem; align-items: center; justify-content: space-between; padding: 1rem 1.25rem; border-bottom: 1px solid var(--line); }
.category-list li:last-child { border-bottom: none; }
.category-list li.editing { background: var(--selected); }
.category-info { flex: 1 1 200px; min-width: 0; overflow-wrap: anywhere; }
.category-info a { font-weight: 700; }
.category-info p, .count { color: var(--ink-soft); font-size: 0.9rem; }
.count { margin-left: 0.5rem; }
.status { padding: 2rem; color: var(--ink-soft); text-align: center; }
</style>
