<template>
  <div class="stepper" role="group" :aria-label="base ? 'Porzioni' : 'Moltiplica le dosi'">
    <button type="button" class="btn btn-icon no-print" aria-label="Diminuisci" :disabled="modelValue <= 1" @click="$emit('update:modelValue', modelValue - 1)">
      <AppIcon name="minus" />
    </button>
    <span aria-live="polite">{{ caption }}</span>
    <button type="button" class="btn btn-icon no-print" aria-label="Aumenta" :disabled="modelValue >= MAX_SERVINGS" @click="$emit('update:modelValue', modelValue + 1)">
      <AppIcon name="plus" />
    </button>
  </div>
</template>

<script setup>
import { computed } from "vue"
import AppIcon from "@/components/AppIcon.vue"

const MAX_SERVINGS = 99

const props = defineProps({
  modelValue: { type: Number, required: true },
  // Porzioni della ricetta originale; se non indicate si moltiplicano le dosi
  base: { type: Number, default: null },
})
defineEmits(["update:modelValue"])

const caption = computed(() => {
  if (!props.base) return `Dosi × ${props.modelValue}`
  return props.modelValue === 1 ? "1 porzione" : `${props.modelValue} porzioni`
})
</script>

<style scoped>
.stepper { display: flex; align-items: center; gap: 0.75rem; }
span { min-width: 6.5rem; font-weight: 700; text-align: center; }
</style>
