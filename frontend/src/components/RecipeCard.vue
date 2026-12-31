<template>
  <article class="recipe-card">
    <div class="cover"><RecipePicture :title="recipe.title" :url="recipe.image_url" /></div>
    <div class="body">
      <h3><router-link :to="`/recipes/${recipe.slug}`">{{ recipe.title }}</router-link></h3>
      <p v-if="recipe.description" class="description">{{ recipe.description }}</p>
      <slot />
      <p v-if="facts.length" class="facts">{{ facts.join(" · ") }}</p>
    </div>
  </article>
</template>

<script setup>
import { computed } from "vue"
import RecipePicture from "@/components/RecipePicture.vue"
import { formatDifficulty, formatMinutes, totalMinutes } from "@/lib/format.js"

const props = defineProps({ recipe: { type: Object, required: true } })

const facts = computed(() => {
  const minutes = totalMinutes(props.recipe)
  return [
    minutes && formatMinutes(minutes),
    props.recipe.difficulty && formatDifficulty(props.recipe.difficulty),
    props.recipe.categories?.[0]?.name,
  ].filter(Boolean)
})
</script>

<style scoped>
.recipe-card { position: relative; display: flex; flex-direction: column; overflow: hidden; background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius); transition: box-shadow 0.2s, border-color 0.2s; }
.recipe-card:hover { border-color: var(--primary); box-shadow: var(--shadow); }
.recipe-card:focus-within { border-color: var(--primary); }
.cover { aspect-ratio: 3 / 2; overflow: hidden; }
.body { display: flex; flex-direction: column; flex: 1; gap: 0.4rem; padding: 0.9rem 1rem 1rem; }
h3 a { color: inherit; text-decoration: none; }
/* Tutta la scheda è cliccabile, ma per tastiera e screen reader resta un solo link */
h3 a::after { content: ""; position: absolute; inset: 0; }
.description { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; color: var(--ink-soft); font-size: 0.9rem; }
.facts { margin-top: auto; padding-top: 0.25rem; color: var(--ink-soft); font-size: 0.85rem; }
</style>
