<template>
  <img v-if="url && failedUrl !== url" class="picture" :src="url" alt="" loading="lazy" @error="failedUrl = url" />
  <RecipeTile v-else :title="title" />
</template>

<script setup>
import { ref } from "vue"
import RecipeTile from "@/components/RecipeTile.vue"

defineProps({
  title: { type: String, required: true },
  url: { type: String, default: null },
})

// Le foto stanno su siti esterni e possono sparire: in quel caso torna la piastrella
const failedUrl = ref(null)
</script>

<style scoped>
.picture { display: block; width: 100%; height: 100%; object-fit: cover; }
</style>
