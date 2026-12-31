<template>
  <ul v-if="store.running.length" class="timer-bar" aria-label="Timer attivi">
    <li v-for="timer in store.running" :key="timer.id" :class="{ expired: !timer.remaining }">
      <AppIcon name="clock" />
      <span class="label-text">{{ timer.label }}</span>
      <strong :role="timer.remaining ? undefined : 'alert'">
        {{ timer.remaining ? formatCountdown(timer.remaining) : "Tempo scaduto" }}
      </strong>
      <button type="button" :aria-label="`Ferma il timer ${timer.label}`" @click="store.stop(timer.id)">
        <AppIcon name="close" />
      </button>
    </li>
  </ul>
</template>

<script setup>
import AppIcon from "@/components/AppIcon.vue"
import { formatCountdown } from "@/lib/format.js"
import { useTimersStore } from "@/stores/timers.js"

const store = useTimersStore()
</script>

<style scoped>
.timer-bar { display: grid; grid-template-columns: minmax(0, 1fr); gap: 0.5rem; }
li { display: flex; align-items: center; gap: 0.6rem; padding: 0.25rem 0.25rem 0.25rem 0.9rem; border-radius: 999px; background: var(--lemon); color: var(--on-lemon); }
.label-text { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 0.9rem; }
strong { font-family: var(--font-display); font-size: 1.2rem; font-variant-numeric: tabular-nums; white-space: nowrap; }
button { display: grid; place-items: center; width: 48px; height: 48px; border: none; border-radius: 50%; background: none; color: inherit; cursor: pointer; }
.expired { animation: ring 0.7s ease-in-out infinite alternate; outline: 3px solid #18203a; }
@keyframes ring { to { background-color: #ffe08a; } }
</style>
