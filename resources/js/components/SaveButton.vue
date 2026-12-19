<template>
  <button class="icon-button save-button" :class="{ selected }" :aria-pressed="selected" :aria-label="label" :title="label" @click="toggleSaved(article.id)">
    <Icon name="bookmark" :filled="selected" :size="18" />
  </button>
</template>
<script setup>
import { computed } from 'vue'
import Icon from './Icon.vue'
import { bookmarks, toggleSaved } from '../editorial'
const props = defineProps({ article: { type: Object, required: true } })
const selected = computed(() => bookmarks.value.includes(props.article.id))
const label = computed(() => (selected.value ? 'Hapus dari tersimpan' : 'Simpan artikel') + ' ' + props.article.title)
</script>
