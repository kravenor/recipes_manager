import { defineStore } from "pinia"
import { addIngredients } from "@/lib/shoppingList.js"
import { loadJson, onStoredChange, saveJson } from "@/lib/storage.js"

const STORAGE_KEY = "ricette.shopping"

export const useShoppingStore = defineStore("shopping", {
  state: () => ({ items: loadJson(STORAGE_KEY, []) }),
  getters: {
    remainingCount: (state) => state.items.filter((item) => !item.checked).length,
  },
  actions: {
    add(ingredients, factor = 1) {
      this.update((items) => addIngredients(items, ingredients, factor))
    },
    toggle(key) {
      this.update((items) => items.map((item) => (item.key === key ? { ...item, checked: !item.checked } : item)))
    },
    removeChecked() {
      this.update((items) => items.filter((item) => !item.checked))
    },
    replace(items) {
      this.update(() => items)
    },
    // Riparte sempre da ciò che è salvato: un'altra scheda può aver cambiato la lista
    update(change) {
      this.items = change(loadJson(STORAGE_KEY, this.items))
      saveJson(STORAGE_KEY, this.items)
    },
    syncAcrossTabs() {
      onStoredChange(STORAGE_KEY, () => { this.items = loadJson(STORAGE_KEY, []) })
    },
  },
})
