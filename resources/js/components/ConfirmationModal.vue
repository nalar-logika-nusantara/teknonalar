<template>
  <DialogPanel v-if="show" :title="title" @close="$emit('cancel')">
    <p class="text-secondary">{{ message }}</p>
    <div class="flex gap-3 justify-end mt-6">
      <button class="secondary" @click="$emit('cancel')">Batal</button>
      <button class="primary" @click="$emit('confirm')">Konfirmasi</button>
    </div>
  </DialogPanel>
</template>
<script setup>
import DialogPanel from './DialogPanel.vue'
defineProps({show:Boolean,title:String,message:String})
defineEmits(['confirm','cancel'])
</script>
