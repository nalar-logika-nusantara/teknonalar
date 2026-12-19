<template>
  <img :src="source" :srcset="srcset" :alt="alt" :loading="eager ? 'eager' : 'lazy'"
       :fetchpriority="eager ? 'high' : 'auto'" decoding="async" @error="failed" />
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { mediaPath, coverFor } from '../editorial'
const props = defineProps({ src: String, preview: String, category: String, alt: { type: String, default: '' }, eager: Boolean })
const fallback = ref(false)
const previewFailed = ref(false)
watch(() => [props.src, props.preview], () => { fallback.value = previewFailed.value = false })
function failed() {
  if (props.preview && !previewFailed.value) previewFailed.value = true
  else fallback.value = true
}
const source = computed(() => {
  if (props.preview && !previewFailed.value) return mediaPath(props.preview)
  return !fallback.value && mediaPath(props.src) || coverFor(props.category)
})
const srcset = computed(() => source.value === '/editorial/chip-ai.webp'
  ? '/editorial/chip-ai-sm.webp 840w, /editorial/chip-ai.webp 1672w' : undefined)
</script>
