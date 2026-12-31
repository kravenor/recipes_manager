<template>
  <div v-if="store.error" class="notice notice-error" role="alert">
    {{ store.error }}
    <button type="button" class="btn" @click="$emit('retry')">Riprova</button>
  </div>
  <div v-else-if="store.loading && !store.recipes.length" class="grid" aria-hidden="true">
    <div v-for="index in 6" :key="index" class="skeleton"></div>
  </div>
  <slot v-else-if="!store.recipes.length" name="empty" />
  <template v-else>
    <div class="grid" :class="{ stale: store.loading }" :aria-busy="store.loading">
      <RecipeCard v-for="recipe in store.recipes" :key="recipe.id" :recipe="recipe">
        <slot name="card" :recipe="recipe" />
      </RecipeCard>
    </div>
    <nav v-if="paginated && store.pagination.last_page > 1" class="pagination" aria-label="Pagine">
      <button type="button" class="btn" :disabled="store.pagination.current_page === 1" @click="$emit('page', store.pagination.current_page - 1)">
        <AppIcon name="back" /> Precedente
      </button>
      <span>Pagina {{ store.pagination.current_page }} di {{ store.pagination.last_page }}</span>
      <button type="button" class="btn" :disabled="store.pagination.current_page === store.pagination.last_page" @click="$emit('page', store.pagination.current_page + 1)">
        Successiva <AppIcon name="next" />
      </button>
    </nav>
  </template>
</template>

<script setup>
import AppIcon from "@/components/AppIcon.vue"
import RecipeCard from "@/components/RecipeCard.vue"
import { useRecipesStore } from "@/stores/recipes.js"

defineProps({ paginated: { type: Boolean, default: true } })
defineEmits(["page", "retry"])

const store = useRecipesStore()
</script>

<style scoped>
.grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 260px), 1fr)); gap: 1.25rem; transition: opacity 0.15s; }
.grid.stale { opacity: 0.55; }
.skeleton { aspect-ratio: 1; border-radius: var(--radius); background: var(--surface-sunken); animation: pulse 1.2s ease-in-out infinite alternate; }
@keyframes pulse { to { opacity: 0.5; } }
.pagination { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 1rem; margin-top: 2rem; }
.notice { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; }
</style>
