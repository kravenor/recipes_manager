<template>
  <div class="category-manage">
    <div class="header">
      <h1>Gestione categorie</h1>
      <router-link to="/categories">Vedi le ricette per categoria</router-link>
    </div>

    <form class="card category-form" @submit.prevent="submit">
      <h2>{{ editingId ? "Modifica categoria" : "Nuova categoria" }}</h2>
      <div class="form-group">
        <label for="name">Nome *</label>
        <input
          id="name"
          ref="nameInput"
          v-model="form.name"
          type="text"
          required
          maxlength="255"
          placeholder="Es. Piatti unici"
        />
      </div>
      <div class="form-group">
        <label for="description">Descrizione</label>
        <input id="description" v-model="form.description" type="text" maxlength="1000" />
      </div>

      <div v-if="formError" class="error-message" role="alert">{{ formError }}</div>

      <div class="form-actions">
        <button v-if="editingId" type="button" class="btn-secondary" :disabled="saving" @click="resetForm">
          Annulla
        </button>
        <button type="submit" class="btn-primary" :disabled="saving">
          {{ saving ? "Salvataggio..." : editingId ? "Salva modifiche" : "Aggiungi categoria" }}
        </button>
      </div>
    </form>

    <div v-if="listError" class="error-message" role="alert">{{ listError }}</div>

    <p v-if="store.loading" class="status">Caricamento...</p>
    <div v-else-if="store.error" class="error-message" role="alert">
      Impossibile caricare le categorie.
      <button type="button" class="btn-secondary" @click="store.fetchCategories()">Riprova</button>
    </div>
    <p v-else-if="store.categories.length === 0" class="status">
      Nessuna categoria: aggiungi la prima dal modulo qui sopra.
    </p>
    <ul v-else class="card category-list">
      <li v-for="cat in store.categories" :key="cat.id" :class="{ editing: cat.id === editingId }">
        <div class="category-info">
          <strong>{{ cat.name }}</strong>
          <span class="count">{{ formatCount(cat.recipes_count) }}</span>
          <p v-if="cat.description">{{ cat.description }}</p>
        </div>
        <div class="category-actions">
          <button
            type="button"
            class="btn-secondary"
            :disabled="busy"
            :aria-label="`Modifica ${cat.name}`"
            @click="edit(cat)"
          >
            Modifica
          </button>
          <button
            type="button"
            class="btn-danger"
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

const formatCount = (count) => (count === 1 ? "1 ricetta" : `${count} ricette`)

const errorMessage = (err, fallback) => {
  const errors = err.response?.data?.errors
  return errors ? Object.values(errors).flat().join(" ") : fallback
}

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
    formError.value = errorMessage(err, "Errore durante il salvataggio. Riprova.")
  } finally {
    saving.value = false
  }
}

const remove = async (cat) => {
  const consequence = cat.recipes_count
    ? ` Verrà tolta da ${formatCount(cat.recipes_count)}, senza eliminare alcuna ricetta.`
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
.category-manage { max-width: 800px; margin: 0 auto; }
.header { display: flex; flex-wrap: wrap; gap: 0.5rem 1rem; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
.header a { color: #bf360c; }
h1 { color: #333; }
h2 { font-size: 1.25rem; margin-bottom: 1rem; }
.card { background: white; border-radius: 8px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); }
.category-form { padding: 1.5rem; margin-bottom: 1.5rem; }
.form-group { margin-bottom: 1rem; }
label { display: block; margin-bottom: 0.5rem; font-weight: 500; color: #555; }
input { width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 4px; font-size: 1rem; }
input:focus { outline: 2px solid #e65100; border-color: #e65100; }
.form-actions, .category-actions { display: flex; gap: 0.5rem; justify-content: flex-end; }
.category-list { list-style: none; }
.category-list li { display: flex; flex-wrap: wrap; gap: 0.75rem 1rem; justify-content: space-between; align-items: center; padding: 1rem 1.5rem; border-bottom: 1px solid #eee; }
.category-list li:last-child { border-bottom: none; }
.category-list li.editing { background: #fff3e0; }
.category-info { flex: 1 1 200px; min-width: 0; overflow-wrap: anywhere; }
.category-info p { color: #666; font-size: 0.9rem; margin-top: 0.25rem; }
.count { margin-left: 0.5rem; color: #666; font-size: 0.85rem; }
.btn-primary, .btn-secondary, .btn-danger { padding: 0.6rem 1rem; border-radius: 4px; cursor: pointer; font-size: 1rem; }
.btn-primary { background: #e65100; color: white; border: 1px solid #e65100; }
.btn-secondary { background: white; color: #555; border: 1px solid #ddd; }
.btn-danger { background: white; color: #c62828; border: 1px solid #c62828; }
button:disabled { opacity: 0.6; cursor: not-allowed; }
.error-message { background: #ffebee; color: #c62828; padding: 1rem; border-radius: 4px; margin-bottom: 1rem; }
.status { text-align: center; padding: 2rem; color: #666; }
</style>
