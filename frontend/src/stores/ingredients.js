import { defineStore } from "pinia"
import apiClient from "@/api/client.js"

export const useIngredientsStore = defineStore("ingredients", {
  actions: {
    async searchIngredients(query) {
      const response = await apiClient.get("/ingredients/search", { params: { q: query } })
      return response.data.data
    },
    async findOrCreateIngredient(name, category = null) {
      const response = await apiClient.post("/ingredients/find-or-create", { name, category })
      return response.data
    },
  },
})
