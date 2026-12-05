<template>
  <div class="recipe-transfer">
    <h1>Esporta / Importa ricette</h1>

    <section class="card">
      <h2>Esporta</h2>
      <p>Scarica tutte le ricette, con ingredienti, categorie e tag, in un file JSON.</p>
      <button type="button" class="btn-primary" :disabled="exporting" @click="exportAll">
        {{ exporting ? "Esportazione..." : "Scarica file JSON" }}
      </button>
      <p v-if="exportError" class="message error" role="alert">{{ exportError }}</p>
    </section>

    <section class="card">
      <h2>Importa</h2>
      <p>
        Carica un file JSON esportato da Ricette. Le ricette già presenti (stesso slug) vengono saltate
        e restano invariate.
      </p>
      <label for="import-file">File da importare</label>
      <input id="import-file" ref="fileInput" type="file" accept=".json,application/json" @change="onFileChange" />
      <button type="button" class="btn-primary" :disabled="!file || importing" @click="importFile">
        {{ importing ? "Importazione..." : "Importa" }}
      </button>

      <p v-if="importError" class="message error" role="alert">{{ importError }}</p>

      <div v-if="report" class="message success" role="status">
        <p>
          Importate <strong>{{ report.meta.created_count }}</strong> ricette su {{ report.meta.total }},
          saltate <strong>{{ report.meta.skipped_count }}</strong> perché già presenti.
        </p>
        <details v-if="report.data.skipped.length">
          <summary>Ricette saltate</summary>
          <ul>
            <li v-for="slug in report.data.skipped" :key="slug">{{ slug }}</li>
          </ul>
        </details>
      </div>
    </section>
  </div>
</template>

<script setup>
import { ref } from "vue"
import { useRecipesStore } from "@/stores/recipes.js"

const store = useRecipesStore()

const exporting = ref(false)
const exportError = ref(null)

const fileInput = ref(null)
const file = ref(null)
const importing = ref(false)
const importError = ref(null)
const report = ref(null)

async function exportAll() {
  exporting.value = true
  exportError.value = null
  try {
    await store.exportRecipes()
  } catch (err) {
    console.error("Failed to export recipes:", err)
    exportError.value = "Esportazione non riuscita. Riprova."
  } finally {
    exporting.value = false
  }
}

function onFileChange(event) {
  file.value = event.target.files[0] || null
  importError.value = null
  report.value = null
}

async function importFile() {
  importing.value = true
  importError.value = null
  report.value = null

  let payload
  try {
    payload = JSON.parse(await file.value.text())
  } catch {
    importError.value = "Il file non è un JSON valido."
    importing.value = false
    return
  }

  try {
    report.value = await store.importRecipes(payload)
    file.value = null
    fileInput.value.value = ""
  } catch (err) {
    console.error("Failed to import recipes:", err)
    const errors = err.response?.data?.errors
    importError.value = errors
      ? `File non valido: ${Object.values(errors).flat().slice(0, 5).join(", ")}`
      : err.response?.data?.message || "Importazione non riuscita. Riprova."
  } finally {
    importing.value = false
  }
}
</script>

<style scoped>
.recipe-transfer {
  max-width: 800px;
  margin: 0 auto;
}

h1 {
  margin-bottom: 1.5rem;
  color: #333;
}

.card {
  background: white;
  padding: 2rem;
  border-radius: 8px;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
  margin-bottom: 1.5rem;
}

h2 {
  margin-bottom: 0.5rem;
  color: #333;
}

p {
  margin-bottom: 1rem;
  color: #555;
  line-height: 1.5;
}

label {
  display: block;
  margin-bottom: 0.5rem;
  font-weight: 500;
  color: #555;
}

input[type="file"] {
  display: block;
  margin-bottom: 1rem;
}

.btn-primary {
  padding: 0.75rem 1.5rem;
  background: #e65100;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 1rem;
}

.btn-primary:hover:not(:disabled) {
  background: #d84315;
}

.btn-primary:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}

.message {
  margin-top: 1rem;
  padding: 1rem;
  border-radius: 4px;
}

.message p {
  margin: 0;
  color: inherit;
}

.error {
  background: #ffebee;
  color: #c62828;
}

.success {
  background: #e8f5e9;
  color: #2e7d32;
}

details {
  margin-top: 0.5rem;
}

details ul {
  margin: 0.5rem 0 0 1.5rem;
}
</style>
