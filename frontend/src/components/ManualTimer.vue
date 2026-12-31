<template>
  <form v-if="isOpen" class="manual-timer" @submit.prevent="start">
    <label for="manual-minutes">Minuti</label>
    <input id="manual-minutes" ref="minutesInput" v-model.number="minutes" class="field" type="number" inputmode="numeric" min="1" max="1440" required />
    <button type="submit" class="btn btn-primary">Avvia</button>
    <button type="button" class="btn btn-icon" aria-label="Chiudi senza avviare" @click="isOpen = false"><AppIcon name="close" /></button>
  </form>
  <button v-else type="button" class="btn" @click="open"><AppIcon name="clock" /> Altro timer</button>
</template>

<script setup>
import { nextTick, ref } from "vue"
import AppIcon from "@/components/AppIcon.vue"

const emit = defineEmits(["start"])

const isOpen = ref(false)
const minutes = ref(null)
const minutesInput = ref(null)

const open = async () => {
  isOpen.value = true
  await nextTick()
  minutesInput.value.focus()
}

const start = () => {
  emit("start", minutes.value)
  minutes.value = null
  isOpen.value = false
}
</script>

<style scoped>
.manual-timer { display: flex; align-items: center; gap: 0.6rem; }
.field { width: 5.5rem; }
</style>
