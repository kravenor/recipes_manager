<template>
  <div class="page-narrow">
    <h1>Esporta / Importa ricette</h1>

    <section class="card">
      <h2>Esporta</h2>
      <p>Scarica tutte le ricette, con ingredienti, categorie e tag, in un file JSON.</p>
      <button type="button" class="btn btn-primary" :disabled="exporting" @click="exportAll">
        {{ exporting ? "Esportazione..." : "Scarica file JSON" }}
      </button>
      <p v-if="exportError" class="notice notice-error" role="alert">{{ exportError }}</p>
    </section>

    <section class="card">
      <h2>Importa</h2>
      <p>
        Carica un file JSON esportato da Ricette. Le ricette già presenti (stesso indirizzo) vengono saltate
        e restano invariate.
      </p>
      <label class="label" for="import-file">File da importare</label>
      <input id="import-file" ref="fileInput" class="field" type="file" accept=".json,application/json" @change="onFileChange" />
      <button type="button" class="btn btn-primary" :disabled="!file || importing" @click="importFile">
        {{ importing ? "Importazione..." : "Importa" }}
      </button>

      <p v-if="importError" class="notice notice-error" role="alert">{{ importError }}</p>

      <div v-if="report" class="notice notice-success" role="status">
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
import { apiErrorMessage } from "@/lib/apiError.js"
import { useRecipesStore } from "@/stores/recipes.js"

// Un file sbagliato può generare un errore per ogni ricetta
const MAX_ERROR_LENGTH = 500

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
    importError.value = apiErrorMessage(err, "Importazione non riuscita. Riprova.").slice(0, MAX_ERROR_LENGTH)
  } finally {
    importing.value = false
  }
}
</script>

<style scoped>
h1 { margin-bottom: 1.25rem; }
.card { display: grid; gap: 1rem; justify-items: start; margin-bottom: 1.25rem; }
.card .label { margin-bottom: -0.6rem; }
.notice { width: 100%; overflow-wrap: anywhere; }
details ul { margin: 0.5rem 0 0 1.25rem; list-style: disc; }
</style>
