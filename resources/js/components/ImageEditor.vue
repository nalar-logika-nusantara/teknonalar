<template>
  <DialogPanel title="Edit sampul" @close="$emit('close')" :busy="busy">
    <canvas ref="canvas" class="max-h-[50vh] max-w-full mx-auto rounded-lg"></canvas>
    <p v-if="error" role="alert" class="danger my-3">{{ error }}</p>
    <div class="flex flex-wrap gap-4 items-center mt-6">
      <button type="button" class="secondary" @click="rotation = (rotation + 90) % 360">Putar 90°</button>
      <label class="flex items-center gap-2">Zoom<input v-model.number="zoom" type="range" min="1" max="3" step=".05"></label>
      <button type="button" class="primary" :disabled="busy || !loaded" @click="save">Terapkan</button>
    </div>
  </DialogPanel>
</template>
<script setup>
import { ref, watch, onMounted } from 'vue'
import DialogPanel from './DialogPanel.vue'
const props = defineProps({ source: String })
const emit = defineEmits(['close', 'save'])
const canvas = ref(null), zoom = ref(1), rotation = ref(0), loaded = ref(false)
const busy = ref(false), error = ref('')
const img = new Image()
function draw() {
  if (!canvas.value || !loaded.value) return
  const ratio = Math.min(1, 1920 / Math.max(img.naturalWidth, img.naturalHeight))
  const width = Math.max(1, Math.round(img.naturalWidth * ratio)), height = Math.max(1, Math.round(img.naturalHeight * ratio))
  const target = canvas.value
  target.width = rotation.value % 180 ? height : width
  target.height = rotation.value % 180 ? width : height
  const context = target.getContext('2d')
  context.translate(target.width / 2, target.height / 2)
  context.rotate(rotation.value * Math.PI / 180)
  context.scale(zoom.value, zoom.value)
  context.drawImage(img, -width / 2, -height / 2, width, height)
}
watch([rotation,zoom], draw)
onMounted(() => {
  img.crossOrigin = 'anonymous'
  img.onload = () => { loaded.value = true; draw() }
  img.onerror = () => { error.value = 'Gambar ini tidak bisa diedit. Unggah berkas dari perangkat Anda.' }
  img.src = props.source
})
function save() {
  busy.value = true
  canvas.value.toBlob(blob => {
    busy.value = false
    if (!blob || blob.size > 5242880) { error.value = 'Gambar hasil edit terlalu besar.'; return }
    emit('save', new File([blob], blob.type === 'image/webp' ? 'sampul.webp' : 'sampul.png', { type:blob.type }))
  }, 'image/webp', .9)
}
</script>
