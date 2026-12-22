<template>
  <div id="app">
    <nav class="navbar">
      <div class="nav-brand"><router-link to="/">🍳 Ricette</router-link></div>
      <div class="nav-links">
        <router-link to="/">Home</router-link>
        <router-link to="/recipes">Ricette</router-link>
        <router-link to="/recipes/new">+ Nuova</router-link>
        <details ref="menu" class="nav-menu" @keydown.esc="closeMenu(true)">
          <summary :class="{ active: menuActive }">Gestione</summary>
          <div class="nav-submenu" @click="closeMenu()">
            <router-link to="/manage/categories">Categorie</router-link>
            <router-link to="/recipes/transfer">Esporta/Importa</router-link>
          </div>
        </details>
      </div>
    </nav>
    <main>
      <router-view />
    </main>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from "vue"
import { useRoute } from "vue-router"

const route = useRoute()
const menu = ref(null)

const menuActive = computed(() => ["category-manage", "recipe-transfer"].includes(route.name))

const closeMenu = (restoreFocus = false) => {
  menu.value.open = false
  if (restoreFocus) menu.value.querySelector("summary").focus()
}

const closeOnOutsideClick = (event) => {
  if (!menu.value.contains(event.target)) closeMenu()
}

onMounted(() => document.addEventListener("click", closeOnOutsideClick))
onBeforeUnmount(() => document.removeEventListener("click", closeOnOutsideClick))
</script>

<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
/* Base 18px: tutti i rem delle viste scalano, testi leggibili su tablet a distanza */
html { font-size: 18px; -webkit-text-size-adjust: 100%; }
body { font-family: sans-serif; background: #f5f5f5; }
.navbar { position: sticky; top: 0; z-index: 200; display: flex; justify-content: space-between; align-items: center; padding: 0.5rem 2rem; background: #fff; border-bottom: 1px solid #e0e0e0; }
.nav-brand a { font-size: 1.5rem; font-weight: bold; color: #e65100; text-decoration: none; }
.nav-links { display: flex; gap: 0.5rem; align-items: center; }
.nav-links a { color: #666; text-decoration: none; padding: 0.75rem 1rem; border-radius: 8px; }
.nav-links a:hover, .nav-links a.router-link-exact-active { color: #e65100; background: #fff3e0; }
.nav-menu { position: relative; }
.nav-menu summary { color: #666; padding: 0.75rem 1rem; border-radius: 8px; cursor: pointer; }
.nav-menu summary:hover, .nav-menu summary.active { color: #e65100; background: #fff3e0; }
.nav-submenu { position: absolute; right: 0; top: calc(100% + 0.25rem); display: flex; flex-direction: column; min-width: 100%; padding: 0.5rem; background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15); white-space: nowrap; }
main { padding: 2rem; max-width: 1200px; margin: 0 auto; }

@media (max-width: 1024px) {
  .navbar { padding: 0.5rem 1rem; }
  main { padding: 1.25rem 1rem; }
}

/* Dispositivi touch: target da almeno 48px e niente zoom/doppio tap */
@media (pointer: coarse) {
  a, button, input, select, textarea, [role="button"] { touch-action: manipulation; }
  button, input:not([type="checkbox"]):not([type="radio"]), select, .btn-primary, .btn-secondary { min-height: 48px; font-size: 1rem; }
  select[multiple] { min-height: 10rem; }
  /* Il suggerimento Ctrl/Cmd non serve: su touch la multi-selezione è nativa */
  .help-text { display: none; }
}
</style>
