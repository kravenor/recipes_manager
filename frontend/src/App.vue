<template>
  <a href="#content" class="skip-link" @click.prevent="content.focus()">Vai al contenuto</a>
  <header v-if="!route.meta.immersive" class="navbar">
    <router-link to="/" class="brand">Ricette</router-link>
    <nav class="nav-links" aria-label="Principale">
      <router-link to="/recipes"><AppIcon name="book" /> Ricette</router-link>
      <router-link to="/search-by-ingredients"><AppIcon name="pot" /> Cosa cucino</router-link>
      <router-link to="/shopping">
        <AppIcon name="basket" /> Spesa
        <span v-if="shopping.remainingCount" class="badge">
          {{ shopping.remainingCount }}<span class="visually-hidden"> da comprare</span>
        </span>
      </router-link>
      <router-link to="/recipes/new"><AppIcon name="plus" /> Nuova</router-link>
    </nav>
    <details ref="menu" class="nav-menu" @keydown.esc="closeMenu(true)">
      <summary :class="{ active: menuActive }">Gestione</summary>
      <div class="nav-submenu" @click="closeMenu()">
        <router-link to="/manage/categories">Categorie</router-link>
        <router-link to="/recipes/transfer">Esporta/Importa</router-link>
      </div>
    </details>
  </header>
  <main id="content" ref="content" tabindex="-1" :class="{ immersive: route.meta.immersive }">
    <!-- La chiave ricrea la vista quando cambia l'indirizzo, non quando cambiano solo i filtri -->
    <router-view :key="route.path" />
  </main>
  <TimerBar v-if="!route.meta.immersive" class="floating-timers" />
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from "vue"
import { useRoute } from "vue-router"
import AppIcon from "@/components/AppIcon.vue"
import TimerBar from "@/components/TimerBar.vue"
import { useShoppingStore } from "@/stores/shopping.js"
import { useTimersStore } from "@/stores/timers.js"

const route = useRoute()
const shopping = useShoppingStore()
const menu = ref(null)
const content = ref(null)

const menuActive = computed(() => ["category-manage", "recipe-transfer"].includes(route.name))

const closeMenu = (restoreFocus = false) => {
  menu.value.open = false
  if (restoreFocus) menu.value.querySelector("summary").focus()
}

const closeOnOutsideClick = (event) => {
  if (menu.value && !menu.value.contains(event.target)) closeMenu()
}

// Senza, dopo un cambio pagina il focus si perde e lo screen reader non annuncia nulla
watch(() => route.path, async () => {
  await nextTick()
  const heading = content.value.querySelector("h1")
  if (heading) heading.tabIndex = -1
  ;(heading || content.value).focus({ preventScroll: true })
})

onMounted(() => {
  document.addEventListener("click", closeOnOutsideClick)
  useTimersStore().resume()
  shopping.syncAcrossTabs()
})
onBeforeUnmount(() => document.removeEventListener("click", closeOnOutsideClick))
</script>

<style>
.skip-link { position: fixed; z-index: 400; top: -5rem; left: 1rem; padding: 0.75rem 1rem; background: var(--lemon); color: var(--on-lemon); }
.skip-link:focus { top: 0.5rem; }
.navbar { position: sticky; top: 0; z-index: 200; display: flex; align-items: center; gap: 0.25rem; min-height: var(--nav-height); padding: 0.4rem 1.5rem; background: var(--surface); border-bottom: 1px solid var(--line); }
.brand { margin-right: auto; color: var(--link); font-family: var(--font-display); font-size: 1.6rem; font-weight: 800; letter-spacing: -0.03em; text-decoration: none; }
.nav-links { display: flex; gap: 0.25rem; }
.nav-links a, .nav-menu summary, .nav-submenu a { display: flex; align-items: center; gap: 0.45rem; min-height: 48px; padding: 0 0.9rem; border-radius: var(--radius-small); color: var(--ink-soft); font-weight: 600; text-decoration: none; cursor: pointer; }
.nav-links a:hover, .nav-menu summary:hover, .nav-submenu a:hover { background: var(--surface-sunken); color: var(--ink); }
.nav-links a.router-link-exact-active, .nav-menu summary.active, .nav-submenu a.router-link-exact-active { background: var(--selected); color: var(--link); }
.badge { min-width: 1.5rem; padding: 0 0.4rem; border-radius: 999px; background: var(--lemon); color: var(--on-lemon); font-size: 0.8rem; line-height: 1.5rem; text-align: center; }
.nav-menu { position: relative; }
.nav-submenu { position: absolute; right: 0; top: calc(100% + 0.25rem); min-width: 100%; padding: 0.4rem; background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius-small); box-shadow: var(--shadow); white-space: nowrap; }
main { max-width: 1240px; margin: 0 auto; padding: 1.75rem 1.5rem calc(5rem + var(--bottom-bar)); }
main.immersive { max-width: none; padding: 0; }

/* Telefono: le voci principali stanno in basso, a portata di pollice */
@media (max-width: 760px) {
  :root { --bottom-bar: 4rem; }
  main { padding: 1.25rem 1rem calc(5rem + var(--bottom-bar)); }
  .navbar { padding: 0.25rem 1rem; }
  .nav-links { position: fixed; z-index: 200; right: 0; bottom: 0; left: 0; gap: 0; padding-bottom: env(safe-area-inset-bottom); background: var(--surface); border-top: 1px solid var(--line); }
  .nav-links a { position: relative; flex: 1; flex-direction: column; justify-content: center; gap: 0.1rem; min-height: var(--bottom-bar); padding: 0; border-radius: 0; font-size: 0.75rem; }
  .nav-links .icon { width: 1.5rem; height: 1.5rem; }
  .badge { position: absolute; top: 0.3rem; left: calc(50% + 0.35rem); min-width: 1.2rem; padding: 0 0.3rem; font-size: 0.7rem; line-height: 1.2rem; }
}
.floating-timers { position: fixed; z-index: 300; right: 1rem; bottom: calc(1rem + var(--bottom-bar) + env(safe-area-inset-bottom)); width: min(24rem, calc(100vw - 2rem)); }
.floating-timers li { box-shadow: 0 4px 16px rgb(0 0 0 / 0.25); }
</style>
