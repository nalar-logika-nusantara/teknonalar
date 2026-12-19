<template>
  <Teleport to="body">
    <dialog ref="dialog" :aria-label="title" @cancel.prevent="close" @click.self="close">
      <div class="dialog-content">
        <div class="flex items-center justify-between gap-4 mb-5">
          <h2 class="text-xl">{{ title }}</h2>
          <button type="button" class="icon-button" aria-label="Tutup" :disabled="busy" @click="close"><Icon name="close"/></button>
        </div>
        <slot />
      </div>
    </dialog>
  </Teleport>
</template>
<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue'
import Icon from './Icon.vue'
const props = defineProps({ title: String, busy: Boolean })
const emit = defineEmits(['close'])
const dialog = ref(null)
function close() { if (!props.busy) emit('close') }
onMounted(() => dialog.value.showModal())
onBeforeUnmount(() => dialog.value?.close())
</script>
<style>
body:has(dialog[open]) { overflow: hidden; }
dialog { background: var(--bg-card); color: var(--text-primary); width: min(92vw, 610px); border-radius: 16px; margin: auto; max-height: 90dvh; }
dialog::backdrop { background: #030c20aa; }
.dialog-content { padding: clamp(18px,3vw,28px); }
</style>
