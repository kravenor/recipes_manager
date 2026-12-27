<template>
  <svg class="tile" viewBox="0 0 150 100" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
    <defs>
      <pattern :id="patternId" width="50" height="50" patternUnits="userSpaceOnUse">
        <rect width="50" height="50" :fill="tile.ground" />
        <g transform="translate(25 25)">
          <g v-for="turn in [0, 90, 180, 270]" :key="turn" :transform="`rotate(${turn}) translate(-25 -25)`">
            <path :d="tile.corner" :fill="tile.main" />
            <circle cx="5" cy="5" r="2.500" :fill="tile.accent" />
          </g>
          <circle v-if="tile.hasRing" r="19" fill="none" :stroke="tile.main" stroke-width="1" />
          <path
            v-for="angle in tile.angles"
            :key="angle"
            :d="tile.petal"
            :transform="`rotate(${angle})`"
            :fill="tile.main"
            :stroke="tile.ground"
            stroke-width="0.8"
          />
          <circle r="4" :fill="tile.accent" />
        </g>
        <!-- Fuga tra una piastrella e l'altra -->
        <rect width="50" height="50" fill="none" stroke="#18203a" stroke-opacity="0.18" stroke-width="0.7" />
      </pattern>
    </defs>
    <rect width="150" height="100" :fill="`url(#${patternId})`" />
  </svg>
</template>

<script setup>
import { computed, useId } from "vue"
import { createTile } from "@/lib/tile.js"

const props = defineProps({ title: { type: String, required: true } })

const patternId = `tile-${useId()}`
const tile = computed(() => createTile(props.title))
</script>

<style scoped>
.tile { display: block; width: 100%; height: 100%; }
@media (prefers-color-scheme: dark) {
  .tile { filter: brightness(0.82); }
}
</style>
