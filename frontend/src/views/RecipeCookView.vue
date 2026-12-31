<template>
  <div v-if="recipe" class="cook">
    <div class="top">
      <header>
        <router-link class="btn btn-icon" :to="{ name: 'recipe-detail', params: { slug: recipe.slug }, query: route.query }" aria-label="Esci dalla modalità cucina"><AppIcon name="close" /></router-link>
        <h1>{{ recipe.title }}</h1>
        <button
          v-if="recipe.ingredients.length"
          type="button"
          class="btn"
          :aria-expanded="showIngredients"
          aria-controls="cook-ingredients"
          @click="showIngredients = !showIngredients"
        >
          Ingredienti
        </button>
      </header>
      <div class="progress" role="progressbar" aria-label="Avanzamento" :aria-valuenow="stepIndex + 1" aria-valuemin="1" :aria-valuemax="steps.length">
        <span v-for="(_, index) in steps" :key="index" :class="{ done: index <= stepIndex }"></span>
      </div>
      <TimerBar class="timers" />
    </div>

    <div class="stage">
      <section class="step" aria-live="polite">
        <p class="hint">Passaggio {{ stepIndex + 1 }} di {{ steps.length }}</p>
        <p class="step-text" :class="{ long: steps[stepIndex].length > LONG_STEP_LENGTH }">
          <template v-for="(segment, index) in segments" :key="`${stepIndex}-${index}`">
            <button v-if="segment.seconds" type="button" class="duration" :aria-label="`Avvia un timer di ${segment.text}`" @click="startTimer(segment)">
              <AppIcon name="clock" />{{ segment.text }}</button>
            <template v-else>{{ segment.text }}</template>
          </template>
        </p>
        <ManualTimer class="manual" @start="startManualTimer" />
      </section>
      <aside v-if="showIngredients" id="cook-ingredients" class="card">
        <div class="aside-head">
          <h2>Ingredienti</h2>
          <button type="button" class="btn btn-icon" aria-label="Chiudi gli ingredienti" @click="showIngredients = false"><AppIcon name="close" /></button>
        </div>
        <ul>
          <li v-for="ingredient in recipe.ingredients" :key="ingredient.id">
            <span>{{ ingredient.name }} <span v-if="ingredient.notes" class="hint">{{ ingredient.notes }}</span></span>
            <strong>{{ formatDose(ingredient, factor) }}</strong>
          </li>
        </ul>
      </aside>
    </div>

    <footer>
      <button type="button" class="btn" :disabled="stepIndex === 0" @click="move(-1)"><AppIcon name="back" /> Indietro</button>
      <button v-if="isLastStep" type="button" class="btn btn-primary" @click="finish"><AppIcon name="check" /> Ho finito</button>
      <button v-else type="button" class="btn btn-primary" @click="move(1)">Avanti <AppIcon name="next" /></button>
    </footer>
  </div>

  <RecipeUnavailable v-else-if="store.error" @retry="load" />
  <p v-else class="empty" role="status">Caricamento della ricetta…</p>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from "vue"
import { useRoute, useRouter } from "vue-router"
import AppIcon from "@/components/AppIcon.vue"
import ManualTimer from "@/components/ManualTimer.vue"
import RecipeUnavailable from "@/components/RecipeUnavailable.vue"
import TimerBar from "@/components/TimerBar.vue"
import { useWakeLock } from "@/composables/useWakeLock.js"
import { formatDose, formatMinutes } from "@/lib/format.js"
import { findDurations, splitSteps } from "@/lib/instructions.js"
import { setPageTitle } from "@/lib/pageTitle.js"
import { useRecipesStore } from "@/stores/recipes.js"
import { useTimersStore } from "@/stores/timers.js"

const LONG_STEP_LENGTH = 220
// "Ho finito" prende il posto di "Avanti": un doppio tocco non deve chiudere la ricetta
const FINISH_GUARD_MS = 700

const route = useRoute()
const router = useRouter()
const store = useRecipesStore()
const timers = useTimersStore()
useWakeLock()

let movedAt = 0
const showIngredients = ref(false)

const recipe = computed(() => store.currentRecipe)
const steps = computed(() => {
  const found = splitSteps(recipe.value.instructions)
  return found.length ? found : [recipe.value.instructions]
})
// Il passaggio sta nell'indirizzo: ricaricando, o uscendo e rientrando, non si perde il segno
const stepIndex = computed(() => Math.min(Math.max((Number(route.query.step) || 1) - 1, 0), steps.value.length - 1))
const segments = computed(() => findDurations(steps.value[stepIndex.value]))
const isLastStep = computed(() => stepIndex.value === steps.value.length - 1)
const factor = computed(() => (Number(route.query.servings) || recipe.value.servings || 1) / (recipe.value.servings || 1))

const load = async () => {
  await store.fetchRecipe(route.params.slug)
  if (recipe.value) setPageTitle(recipe.value.title)
}

const move = (offset) => {
  const target = stepIndex.value + offset
  if (target < 0 || target >= steps.value.length) return
  movedAt = Date.now()
  router.replace({ query: { ...route.query, step: target ? target + 1 : undefined } })
  window.scrollTo({ top: 0 })
}

const startTimer = (segment) => {
  timers.start(timerLabel(segment.text), segment.seconds)
}

const startManualTimer = (minutes) => timers.start(timerLabel(formatMinutes(minutes)), minutes * 60)

const timerLabel = (duration) => `Passaggio ${stepIndex.value + 1}, ${duration}, ${recipe.value.title}`

const finish = () => {
  if (Date.now() - movedAt < FINISH_GUARD_MS) return
  router.push({ name: "recipe-detail", params: { slug: recipe.value.slug }, query: { servings: route.query.servings } })
}

const onKeydown = (event) => {
  if (!recipe.value || event.target.matches("input") || event.altKey || event.ctrlKey || event.metaKey) return
  if (event.key === "ArrowRight") move(1)
  if (event.key === "ArrowLeft") move(-1)
}

onMounted(() => {
  load()
  document.addEventListener("keydown", onKeydown)
})
onBeforeUnmount(() => document.removeEventListener("keydown", onKeydown))
</script>

<style scoped>
.top { position: sticky; z-index: 10; top: 0; padding-bottom: 0.5rem; background: var(--bg); }
.timers { max-width: 34rem; margin: 0.6rem auto 0; padding: 0 1rem; }
.manual { margin-top: 1.5rem; }
.aside-head { display: flex; align-items: center; justify-content: space-between; }
.cook { display: flex; flex-direction: column; min-height: 100vh; min-height: 100dvh; }
header { display: flex; align-items: center; gap: 1rem; padding: 0.75rem 1rem; }
header h1 { flex: 1; min-width: 0; overflow: hidden; font-size: 1.15rem; letter-spacing: 0; text-overflow: ellipsis; white-space: nowrap; }
.progress { display: flex; gap: 4px; padding: 0 1rem; }
.progress span { flex: 1; height: 6px; border-radius: 3px; background: var(--line); }
.progress .done { background: var(--primary); }
.stage { display: flex; flex: 1; gap: 2rem; align-items: center; width: 100%; max-width: 1240px; margin: 0 auto; padding: 1.5rem clamp(1rem, 5vw, 4rem) 6rem; }
.step { flex: 1; min-width: 0; }
.step .hint { font-size: 1rem; }
.step-text { margin-top: 0.75rem; font-size: clamp(1.6rem, 1rem + 3vw, 2.9rem); font-weight: 500; line-height: 1.35; white-space: pre-line; overflow-wrap: anywhere; }
.step-text.long { font-size: clamp(1.3rem, 1rem + 1.4vw, 1.9rem); }
.duration { display: inline-flex; align-items: center; gap: 0.25em; min-height: 48px; padding: 0 0.4em; border: none; border-radius: 0.3em; background: var(--lemon); color: var(--on-lemon); font-weight: 700; line-height: 1.25; cursor: pointer; }
.duration .icon { width: 0.8em; height: 0.8em; }
aside { flex: 0 0 min(22rem, 40%); max-height: 70vh; overflow-y: auto; }
aside li { display: flex; justify-content: space-between; gap: 1rem; padding: 0.6rem 0; border-bottom: 1px solid var(--line); }
aside strong { text-align: right; }
footer { position: fixed; right: 0; bottom: 0; left: 0; display: flex; gap: 0.75rem; padding: 0.6rem 1rem calc(0.6rem + env(safe-area-inset-bottom)); background: var(--surface); border-top: 1px solid var(--line); }
footer .btn { flex: 1; min-height: 60px; font-size: 1.1rem; }
footer .btn-primary { flex: 2; }
@media (max-width: 760px) {
  .stage { flex-direction: column; align-items: stretch; justify-content: center; }
  .step { flex: none; }
  /* Pannello sopra il passaggio, che resta dov'era: si apre, si legge e si chiude */
  aside { position: fixed; z-index: 20; right: 0; bottom: calc(5rem + env(safe-area-inset-bottom)); left: 0; max-height: 60vh; border-radius: var(--radius) var(--radius) 0 0; box-shadow: 0 -8px 30px rgb(0 0 0 / 0.3); }
  .aside-head { position: sticky; top: -1.25rem; margin: -1.25rem 0 0; padding: 0.75rem 0; background: var(--surface); }
}
</style>
