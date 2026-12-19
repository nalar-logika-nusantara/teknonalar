<template>
  <Workspace title="Riwayat aktivitas" v-bind="state" @load="load">
    <template #actions>
      <RouterLink class="text-link" to="/admin/activity" v-if="route.query.user">Hapus filter akun #{{ route.query.user }}</RouterLink>
      <select v-model="action" class="field" aria-label="Jenis aktivitas" @change="load(1)">
        <option value="">Semua aktivitas</option>
        <option v-for="(label, key) in actions" :key="key" :value="key">{{ label }}</option>
      </select>
    </template>
    <section class="portal-panel"><ActivityList :items="items"/></section>
  </Workspace>
</template>
<script setup>
import { ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import ActivityList from './ActivityList.vue'
import Workspace from './Workspace.vue'
import { useListing } from '../composables/useListing'
import { actions } from '../portal'
const route = useRoute()
const action = ref('')
const { state, items, load } = useListing(() => '/admin/audit-logs?' + new URLSearchParams({
  action: action.value, user_id: route.query.user || ''
}))
watch(() => route.query.user, () => load(1))
</script>
