import { defineStore } from "pinia"
import apiClient from "@/api/client.js"

export const useTagsStore = defineStore("tags", {
  state: () => ({ tags: [] }),
  actions: {
    async fetchTags() {
      try {
        const response = await apiClient.get("/tags")
        this.tags = response.data
      } catch (err) {
        // I tag sono un filtro accessorio: senza, la pagina resta utilizzabile
        console.error("Failed to load tags:", err)
      }
    },
  },
})
