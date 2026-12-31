<template>
  <div class="empty" role="alert">
    <h1>{{ store.notFound ? "Questa ricetta non c'è" : "La ricetta non si è caricata" }}</h1>
    <p>{{ store.notFound ? "Forse è stata eliminata, oppure l'indirizzo è sbagliato." : store.error }}</p>
    <div class="chips">
      <button v-if="!store.notFound" type="button" class="btn btn-primary" @click="$emit('retry')">Riprova</button>
      <router-link class="btn" to="/recipes">Vai a tutte le ricette</router-link>
    </div>
  </div>
</template>

<script setup>
import { useRecipesStore } from "@/stores/recipes.js"

defineEmits(["retry"])

const store = useRecipesStore()
</script>
