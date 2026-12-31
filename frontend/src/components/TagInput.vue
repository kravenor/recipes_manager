<template>
  <div class="tag-input">
    <label class="label" :for="inputId">Tag</label>
    <ul v-if="modelValue.length" class="chips">
      <li v-for="tag in modelValue" :key="tag">
        <button type="button" class="chip selected" :aria-label="`Togli il tag ${tag}`" @click="remove(tag)">
          {{ tag }} <AppIcon name="close" />
        </button>
      </li>
    </ul>
    <input
      :id="inputId"
      v-model="draft"
      class="field"
      type="text"
      maxlength="50"
      :list="`${inputId}-known`"
      placeholder="Es. veloce, estate, della nonna"
      :aria-describedby="`${inputId}-hint`"
      @keydown.enter.prevent="commit"
      @input="commitOnComma"
      @blur="commit"
    />
    <p :id="`${inputId}-hint`" class="hint">Separa i tag con Invio o una virgola.</p>
    <datalist :id="`${inputId}-known`">
      <option v-for="tag in suggestions" :key="tag" :value="tag"></option>
    </datalist>
  </div>
</template>

<script setup>
import { ref, useId } from "vue"
import AppIcon from "@/components/AppIcon.vue"

const props = defineProps({
  modelValue: { type: Array, default: () => [] },
  suggestions: { type: Array, default: () => [] },
})
const emit = defineEmits(["update:modelValue"])

const inputId = `tags-${useId()}`
const draft = ref("")

const isNew = (tag, tags) => !tags.some((known) => known.toLowerCase() === tag.toLowerCase())

const commit = () => {
  const typed = draft.value.split(",").map((tag) => tag.trim()).filter((tag) => /[\p{L}\p{N}]/u.test(tag))
  draft.value = ""
  if (!typed.length) return
  emit("update:modelValue", typed.reduce((tags, tag) => (isNew(tag, tags) ? [...tags, tag] : tags), props.modelValue))
}

const commitOnComma = () => {
  if (draft.value.includes(",")) commit()
}

const remove = (tag) => emit("update:modelValue", props.modelValue.filter((known) => known !== tag))
</script>

<style scoped>
.tag-input { display: grid; gap: 0.5rem; }
.tag-input .label { margin-bottom: -0.15rem; }
</style>
