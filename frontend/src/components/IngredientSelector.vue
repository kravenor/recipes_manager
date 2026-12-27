<template>
  <div class="ingredient-selector">
    <label class="label" :for="inputId">{{ label }}</label>
    <div ref="searchContainer" class="search" @focusout="closeWhenLeaving">
      <input
        :id="inputId"
        v-model="searchQuery"
        class="field"
        type="text"
        role="combobox"
        aria-autocomplete="list"
        :aria-expanded="isOpen"
        :aria-controls="`${inputId}-options`"
        :aria-activedescendant="isOpen ? `${inputId}-option-${activeIndex}` : undefined"
        placeholder="Scrivi un ingrediente, es. pomodoro"
        autocomplete="off"
        @input="scheduleSearch"
        @focus="scheduleSearch"
        @keydown.esc="close"
        @keydown.down.prevent="moveActive(1)"
        @keydown.up.prevent="moveActive(-1)"
        @keydown.enter.prevent="chooseActive"
      />
      <ul v-if="isOpen" :id="`${inputId}-options`" class="options" role="listbox" :aria-label="label">
        <li
          v-for="(option, index) in options"
          :id="`${inputId}-option-${index}`"
          :key="option.id"
          role="option"
          :aria-selected="index === activeIndex"
          :class="{ active: index === activeIndex }"
          @mousedown.prevent
          @click="add(option)"
        >
          <span>{{ option.isNew ? `Aggiungi “${option.name}”` : option.name }}</span>
          <span v-if="option.category" class="hint">{{ option.category }}</span>
        </li>
      </ul>
    </div>
    <p v-if="alreadyAdded" class="hint" role="status">
      “{{ searchQuery.trim() }}” è già in elenco{{ namesOnly ? "" : ": se serve in due momenti, scrivilo nelle note" }}.
    </p>
    <p v-if="searchFailed" class="hint" role="status">Suggerimenti non disponibili: premi Invio per aggiungere comunque l'ingrediente.</p>

    <ul v-if="namesOnly && modelValue.length" class="chips">
      <li v-for="(ingredient, index) in modelValue" :key="ingredient.id">
        <button type="button" class="chip selected" :aria-label="`Togli ${ingredient.name}`" @click="remove(index)">
          {{ ingredient.name }} <AppIcon name="close" />
        </button>
      </li>
    </ul>
    <ul v-else-if="modelValue.length" class="rows">
      <li v-for="(ingredient, index) in modelValue" :key="ingredient.id">
        <span class="name">{{ ingredient.name }}</span>
        <input
          class="field quantity"
          type="text"
          placeholder="Q.tà"
          :aria-invalid="isInvalidQuantity(ingredient.quantity)"
          :aria-label="`Quantità di ${ingredient.name}`"
          :value="ingredient.quantity"
          @input="change(index, 'quantity', $event.target.value)"
          @keydown.enter.prevent
        />
        <input
          class="field unit"
          type="text"
          placeholder="Unità"
          :aria-label="`Unità di ${ingredient.name}`"
          :list="`${inputId}-units`"
          :value="ingredient.unit"
          @input="change(index, 'unit', $event.target.value)"
          @keydown.enter.prevent
        />
        <input
          class="field notes"
          type="text"
          placeholder="Note, es. tritato"
          :aria-label="`Note su ${ingredient.name}`"
          :value="ingredient.notes"
          @input="change(index, 'notes', $event.target.value)"
          @keydown.enter.prevent
        />
        <button type="button" class="btn btn-icon" :aria-label="`Togli ${ingredient.name}`" @click="remove(index)">
          <AppIcon name="close" />
        </button>
        <p v-if="isInvalidQuantity(ingredient.quantity)" class="row-message error" role="alert">
          Scrivi solo un numero, es. 200, 1,5 o 1/2. L'unità va nel campo accanto, tutto il resto nelle note.
        </p>
        <label v-if="!ingredient.hasDepartment" class="row-message department">
          <span class="hint">Reparto, per la spesa</span>
          <select class="field" :value="ingredient.category || ''" @change="change(index, 'category', $event.target.value)">
            <option value="">Non indicato</option>
            <option v-for="department in DEPARTMENTS" :key="department" :value="department">{{ department }}</option>
          </select>
        </label>
      </li>
    </ul>
    <datalist :id="`${inputId}-units`">
      <option v-for="unit in COMMON_UNITS" :key="unit" :value="unit"></option>
    </datalist>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, useId } from "vue"
import AppIcon from "@/components/AppIcon.vue"
import { parseQuantity } from "@/lib/format.js"
import { DEPARTMENTS, normalizeName } from "@/lib/ingredients.js"
import { useIngredientsStore } from "@/stores/ingredients.js"

const COMMON_UNITS = ["g", "kg", "ml", "l", "cucchiaio", "cucchiai", "cucchiaino", "cucchiaini", "spicchio", "pizzico", "q.b."]
const MIN_QUERY_LENGTH = 2
const SEARCH_DELAY_MS = 200

const props = defineProps({
  modelValue: { type: Array, default: () => [] },
  label: { type: String, default: "Ingredienti" },
  // Solo i nomi, senza dosi: per cercare ricette
  namesOnly: { type: Boolean, default: false },
})
const emit = defineEmits(["update:modelValue"])

const ingredientsStore = useIngredientsStore()
const inputId = `ingredients-${useId()}`
const searchContainer = ref(null)
const searchQuery = ref("")
const suggestions = ref([])
const activeIndex = ref(0)
const isSearching = ref(false)
const searchFailed = ref(false)
const isDismissed = ref(true)
let searchTimeout = null

const isSelected = (name) => props.modelValue.some((ingredient) => normalizeName(ingredient.name) === normalizeName(name))

const options = computed(() => {
  const name = searchQuery.value.trim().toLowerCase()
  if (name.length < MIN_QUERY_LENGTH) return []
  const available = suggestions.value.filter((suggestion) => !isSelected(suggestion.name))
  if (isSelected(name)) return available
  // Per primo sempre ciò che è stato digitato: Invio non deve scegliere un ingrediente diverso
  const exact = suggestions.value.find((suggestion) => suggestion.name.toLowerCase() === name)
  const others = available.filter((suggestion) => suggestion !== exact)
  return [exact || { id: `local-${name}`, name, isNew: true }, ...others]
})
const alreadyAdded = computed(() => searchQuery.value.trim().length >= MIN_QUERY_LENGTH && isSelected(searchQuery.value))
const isOpen = computed(() => !isDismissed.value && !isSearching.value && options.value.length > 0)

const scheduleSearch = () => {
  clearTimeout(searchTimeout)
  const query = searchQuery.value.trim()
  isDismissed.value = false
  activeIndex.value = 0
  if (query.length < MIN_QUERY_LENGTH) {
    suggestions.value = []
    isSearching.value = false
    return
  }
  isSearching.value = true
  searchTimeout = setTimeout(() => search(query), SEARCH_DELAY_MS)
}

const search = async (query) => {
  let found = []
  let failed = false
  try {
    found = await ingredientsStore.searchIngredients(query)
  } catch (err) {
    console.error("Failed to search ingredients:", err)
    failed = true
  }
  // Nel frattempo il testo può essere cambiato: vale solo l'ultima ricerca
  if (query !== searchQuery.value.trim()) return
  suggestions.value = found
  searchFailed.value = failed
  isSearching.value = false
}

const isInvalidQuantity = (quantity) => Number.isNaN(parseQuantity(quantity))

const moveActive = (step) => {
  if (!isOpen.value) return
  activeIndex.value = (activeIndex.value + step + options.value.length) % options.value.length
}

const chooseActive = () => {
  if (alreadyAdded.value && activeIndex.value === 0) return
  const option = options.value[isOpen.value ? activeIndex.value : 0]
  if (option) add(option)
}

const add = (option) => {
  emit("update:modelValue", [
    ...props.modelValue,
    {
      id: option.id,
      name: option.name,
      quantity: "",
      unit: "",
      notes: "",
      category: option.category || "",
      hasDepartment: Boolean(option.category),
    },
  ])
  clearTimeout(searchTimeout)
  searchQuery.value = ""
  suggestions.value = []
  isSearching.value = false
}

const change = (index, field, value) => {
  emit("update:modelValue", props.modelValue.map((ingredient, position) =>
    position === index ? { ...ingredient, [field]: value } : ingredient))
}

const remove = (index) => {
  emit("update:modelValue", props.modelValue.filter((_, position) => position !== index))
}

const close = () => {
  isDismissed.value = true
}

const closeWhenLeaving = (event) => {
  if (!searchContainer.value.contains(event.relatedTarget)) close()
}

onBeforeUnmount(() => clearTimeout(searchTimeout))
</script>

<style scoped>
.ingredient-selector { display: grid; gap: 0.75rem; }
.ingredient-selector > .label { margin-bottom: -0.4rem; }
.search { position: relative; }
.options { position: absolute; z-index: 50; top: calc(100% + 4px); left: 0; right: 0; max-height: 320px; overflow-y: auto; padding: 0.35rem; background: var(--surface); border: 1px solid var(--control-line); border-radius: var(--radius-small); box-shadow: var(--shadow); }
.options li { display: flex; align-items: center; justify-content: space-between; gap: 1rem; min-height: 48px; padding: 0.4rem 0.75rem; border-radius: 6px; cursor: pointer; }
.options li.active, .options li:hover { background: var(--selected); }
.rows { display: grid; gap: 0.5rem; }
.rows li { display: grid; grid-template-columns: minmax(7rem, 1.5fr) 5.5rem 7rem 2fr 48px; gap: 0.5rem; align-items: center; padding: 0.5rem 0.5rem 0.5rem 0.9rem; border-radius: var(--radius-small); background: var(--surface-sunken); }
.name { font-weight: 600; overflow-wrap: anywhere; }
.row-message { grid-column: 1 / -1; }
.error { color: var(--danger); font-size: 0.9rem; }
.quantity[aria-invalid="true"] { border-color: var(--danger); outline: 1px solid var(--danger); }
.department { display: flex; flex-wrap: wrap; align-items: center; gap: 0.25rem 0.75rem; }
.department .field { width: auto; }
@media (max-width: 700px) {
  .rows li { grid-template-columns: 1fr 1fr 48px; }
  .name { grid-column: 1 / 3; }
  .rows .btn-icon { grid-column: 3; grid-row: 1; }
  .rows .notes { grid-column: 1 / -1; }
  .rows .unit { grid-column: 2 / -1; }
}
</style>
