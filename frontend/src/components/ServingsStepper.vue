<template>
  <div class="stepper" role="group" :aria-label="base ? 'Porzioni' : 'Moltiplica le dosi'">
    <button type="button" class="btn btn-icon no-print" aria-label="Diminuisci" :disabled="modelValue <= step" @click="$emit('update:modelValue', modelValue - step)">
      <AppIcon name="minus" />
    </button>
    <span aria-live="polite">{{ caption }}</span>
    <button type="button" class="btn btn-icon no-print" aria-label="Aumenta" :disabled="modelValue >= MAX_SERVINGS" @click="$emit('update:modelValue', modelValue + step)">
      <AppIcon name="plus" />
    </button>
  </div>
</template>

<script setup>
import { computed } from "vue"
import AppIcon from "@/components/AppIcon.vue"
import { formatQuantity } from "@/lib/format.js"

const MAX_SERVINGS = 99

const props = defineProps({
  modelValue: { type: Number, required: true },
  // Porzioni della ricetta originale; se non indicate si moltiplicano le dosi
  base: { type: Number, default: null },
})
defineEmits(["update:modelValue"])

// Senza porzioni indicate si può anche dimezzare
const step = computed(() => (props.base ? 1 : 0.5))

const caption = computed(() => {
  if (!props.base) return `Dosi × ${formatQuantity(props.modelValue)}`
  return props.modelValue === 1 ? "1 porzione" : `${props.modelValue} porzioni`
})
</script>

<style scoped>
.stepper { display: flex; align-items: center; gap: 0.75rem; }
span { min-width: 6.5rem; font-weight: 700; text-align: center; }
</style>
