import { defineStore } from "pinia"
import apiClient from "@/api/client.js"

export const useCategoriesStore = defineStore("categories", {
  state: () => ({ categories: [], loading: false, error: null }),
  actions: {
    async fetchCategories() {
      this.loading = true
      this.error = null
      try {
        const response = await apiClient.get("/categories")
        this.categories = response.data
      } catch (err) {
        this.error = err.message
      } finally {
        this.loading = false
      }
    },
    // Gli errori di scrittura arrivano alla vista, che li mostra accanto al form
    async createCategory(data) {
      const response = await apiClient.post("/categories", data)
      this.categories.push(response.data)
      this.sortCategories()
    },
    async updateCategory(id, data) {
      const response = await apiClient.put(`/categories/${id}`, data)
      this.categories = this.categories.map((c) => (c.id === id ? response.data : c))
      this.sortCategories()
    },
    async deleteCategory(id) {
      await apiClient.delete(`/categories/${id}`)
      this.categories = this.categories.filter((c) => c.id !== id)
    },
    sortCategories() {
      this.categories.sort((a, b) => a.name.localeCompare(b.name, "it"))
    },
  },
})
