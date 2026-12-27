<template>
  <div class="page-narrow">
    <div class="page-head">
      <h1>Lista della spesa</h1>
      <button v-if="shopping.remainingCount" type="button" class="btn" @click="copy"><AppIcon name="copy" /> {{ copyLabel }}</button>
    </div>

    <form class="add" @submit.prevent="addManual">
      <label class="visually-hidden" for="shopping-item">Aggiungi un prodotto</label>
      <input id="shopping-item" v-model="draft" class="field" type="text" maxlength="100" placeholder="Aggiungi un prodotto, es. latte" />
      <button type="submit" class="btn btn-primary" :disabled="!draft.trim()"><AppIcon name="plus" /> Aggiungi</button>
    </form>

    <template v-if="shopping.items.length">
      <section v-for="group in groups" :key="group.category" class="card">
        <h2>{{ group.category }}</h2>
        <ul>
          <li v-for="item in group.items" :key="item.key">
            <label :class="{ checked: item.checked }">
              <input type="checkbox" :checked="item.checked" @change="shopping.toggle(item.key)" />
              <span class="name">{{ item.name }}</span>
              <span class="dose">{{ formatDose(item) }}</span>
            </label>
          </li>
        </ul>
      </section>
      <div class="chips">
        <button type="button" class="btn" :disabled="!hasChecked" @click="shopping.removeChecked()">Togli quello che hai preso</button>
        <button type="button" class="btn btn-danger" @click="clear">Svuota la lista</button>
      </div>
      <p class="hint note">La lista è salvata solo su questo dispositivo.</p>
    </template>
    <div v-else class="empty">
      <h2>Non c'è niente da comprare</h2>
      <p>Apri una ricetta e aggiungi gli ingredienti che ti mancano: le quantità uguali si sommano da sole.</p>
      <router-link class="btn btn-primary" to="/recipes">Scegli una ricetta</router-link>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from "vue"
import AppIcon from "@/components/AppIcon.vue"
import { formatDose } from "@/lib/format.js"
import { groupByCategory, toPlainText } from "@/lib/shoppingList.js"
import { useShoppingStore } from "@/stores/shopping.js"

const COPY_LABEL = "Copia la lista"

const shopping = useShoppingStore()
const draft = ref("")
const copyLabel = ref(COPY_LABEL)

const groups = computed(() => groupByCategory(shopping.items))
const hasChecked = computed(() => shopping.items.some((item) => item.checked))

const addManual = () => {
  const name = draft.value.trim()
  if (name) shopping.add([{ name }])
  draft.value = ""
}

const copy = async () => {
  try {
    await navigator.clipboard.writeText(toPlainText(shopping.items, formatDose))
    copyLabel.value = "Copiata"
  } catch (err) {
    console.warn("Clipboard not available:", err)
    copyLabel.value = "Copia non riuscita"
  }
  setTimeout(() => { copyLabel.value = COPY_LABEL }, 2500)
}

const clear = () => {
  if (window.confirm("Svuotare tutta la lista della spesa?")) shopping.clear()
}
</script>

<style scoped>
.add { display: flex; gap: 0.5rem; margin-bottom: 1.25rem; }
.card { margin-bottom: 1rem; }
h2 { margin-bottom: 0.4rem; }
h2::first-letter { text-transform: uppercase; }
li + li { border-top: 1px solid var(--line); }
label { display: flex; align-items: center; gap: 0.9rem; min-height: 52px; cursor: pointer; }
input[type="checkbox"] { width: 1.4rem; height: 1.4rem; flex-shrink: 0; accent-color: var(--primary); }
.name { flex: 1; min-width: 0; overflow-wrap: anywhere; }
.dose { font-weight: 700; }
.checked { color: var(--ink-soft); text-decoration: line-through; }
.note { margin-top: 1rem; }
</style>
