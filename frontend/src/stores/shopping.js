import { defineStore } from "pinia"
import { addIngredients } from "@/lib/shoppingList.js"
import { loadJson, saveJson } from "@/lib/storage.js"

const STORAGE_KEY = "ricette.shopping"

export const useShoppingStore = defineStore("shopping", {
  state: () => ({ items: loadJson(STORAGE_KEY, []) }),
  getters: {
    remainingCount: (state) => state.items.filter((item) => !item.checked).length,
  },
  actions: {
    add(ingredients, factor = 1) {
      this.replaceItems(addIngredients(this.items, ingredients, factor))
    },
    toggle(key) {
      this.replaceItems(this.items.map((item) => (item.key === key ? { ...item, checked: !item.checked } : item)))
    },
    removeChecked() {
      this.replaceItems(this.items.filter((item) => !item.checked))
    },
    clear() {
      this.replaceItems([])
    },
    replaceItems(items) {
      this.items = items
      saveJson(STORAGE_KEY, items)
    },
  },
})
