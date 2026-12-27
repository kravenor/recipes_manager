import { defineStore } from "pinia"
import apiClient from "@/api/client.js"
import { apiErrorMessage } from "@/lib/apiError.js"

// Le risposte possono arrivare in ordine diverso dalle richieste: vale solo l'ultima
let latestListRequest = 0
let latestRecipeRequest = 0

export const useRecipesStore = defineStore("recipes", {
  state: () => ({
    recipes: [],
    currentRecipe: null,
    loading: false,
    error: null,
    notFound: false,
    pagination: { current_page: 1, last_page: 1, total: 0 },
  }),
  actions: {
    fetchRecipes(params = {}) {
      return this.loadList("/recipes", params)
    },
    searchRecipes(query, params = {}) {
      return this.loadList("/recipes/search", { q: query, ...params })
    },
    async loadList(url, params) {
      const request = ++latestListRequest
      this.loading = true
      this.error = null
      try {
        const response = await apiClient.get(url, { params })
        if (request !== latestListRequest) return
        this.recipes = response.data.data
        this.pagination = response.data.meta
      } catch (err) {
        if (request !== latestListRequest) return
        this.recipes = []
        this.pagination = { current_page: 1, last_page: 1, total: 0 }
        this.error = apiErrorMessage(err, "Non è stato possibile caricare le ricette.")
      } finally {
        if (request === latestListRequest) this.loading = false
      }
    },
    async fetchRecipe(slug) {
      const request = ++latestRecipeRequest
      this.error = null
      this.notFound = false
      // Una ricetta diversa non deve restare a schermo, né finire nel modulo di modifica
      if (this.currentRecipe?.slug !== slug) this.currentRecipe = null
      try {
        const response = await apiClient.get(`/recipes/${encodeURIComponent(slug)}`)
        if (request === latestRecipeRequest) this.currentRecipe = response.data.data
      } catch (err) {
        if (request !== latestRecipeRequest) return
        this.currentRecipe = null
        this.notFound = err.response?.status === 404
        this.error = apiErrorMessage(err, "Non è stato possibile caricare la ricetta.")
      }
    },
    async fetchRandomSlug() {
      const response = await apiClient.get("/recipes", { params: { sort: "random", per_page: 1 } })
      return response.data.data[0]?.slug
    },
    // Gli errori di scrittura arrivano alla vista, che li mostra accanto al form
    async createRecipe(data) {
      const response = await apiClient.post("/recipes", data)
      return response.data.data
    },
    async updateRecipe(id, data) {
      const response = await apiClient.put(`/recipes/${id}`, data)
      return response.data.data
    },
    async deleteRecipe(id) {
      await apiClient.delete(`/recipes/${id}`)
      this.currentRecipe = null
    },
    async exportRecipes() {
      const response = await apiClient.get("/recipes/export", { responseType: "blob" })
      const filename = response.headers["content-disposition"]?.match(/filename="(.+)"/)?.[1] || "ricette.json"
      const url = URL.createObjectURL(response.data)
      const link = document.createElement("a")
      link.href = url
      link.download = filename
      link.click()
      URL.revokeObjectURL(url)
    },
    async importRecipes(payload) {
      const response = await apiClient.post("/recipes/import", payload)
      return response.data
    },
  },
})
