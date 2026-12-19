<template>
  <div class="workspace">
    <nav v-if="!$route.path.startsWith('/admin')" aria-label="Ruang penulis" class="workspace-nav">
      <RouterLink to="/my-articles">Artikel saya</RouterLink>
      <RouterLink v-if="authState.canReview" to="/admin">Portal admin</RouterLink>
    </nav>
    <header v-if="title || $slots.actions" class="page-intro">
      <div><h2 v-if="$route.path.startsWith('/admin')">{{ title }}</h2><h1 v-else>{{ title }}</h1><p v-if="subtitle">{{ subtitle }}</p></div>
      <slot name="actions"/>
    </header>
    <div v-if="loading" role="status" aria-label="Memuat" class="skeleton h-64"></div>
    <div v-else-if="error" role="alert" class="empty"><h2>{{ error }}</h2><button class="secondary mt-5" @click="$emit('load',page)">Coba lagi</button></div>
    <slot v-else />
    <div class="pagination" v-if="pages > 1">
      <button class="secondary" :disabled="page <= 1 || loading" @click="$emit('load',page-1)"><Icon name="left" :size="16"/>Sebelumnya</button>
      <span>{{ page }} / {{ pages }}</span>
      <button class="secondary" :disabled="page >= pages || loading" @click="$emit('load',page+1)">Berikutnya<Icon name="right" :size="16"/></button>
    </div>
  </div>
</template>
<script setup>
import Icon from './Icon.vue'
import { authState } from '../authState'
defineProps({ title: String, subtitle: String, loading: Boolean, error: String, page: Number, pages: Number })
defineEmits(['load'])
</script>
<style>
.workspace-nav,.workspace .page-intro,.pagination,.manage-row,.manage-actions { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
.workspace-nav { border-bottom: 1px solid var(--border-color); gap: 24px; margin-bottom: 30px; font-size: .94rem; color: var(--text-muted); font-weight: 600; }
.workspace-nav a { padding: 4px 0 14px; border-bottom: 2px solid transparent; }
.workspace-nav a.router-link-active { border-color: var(--accent); color: var(--text-link); }
.workspace .page-intro { justify-content: space-between; }
.workspace .field { width: auto; font-size: .95rem; }
.manage-list { border: 1px solid var(--border-color); border-radius: 15px; overflow: hidden; }
.manage-row { padding: 19px 22px; border-bottom: 1px solid var(--border-color); background: var(--bg-card); }
.manage-row:last-child { border: 0; }
.manage-row .info { flex: 1; min-width: 0; }
.manage-row h2 { font-size: 1.1rem; margin-bottom: 5px; }
.manage-row .info p { font-size:.88rem; color:var(--text-muted); }
.manage-row .info a:hover,.manage-row .info button:hover { color: var(--text-link); }
.manage-row img { width: 126px; aspect-ratio: 16/10; object-fit: cover; border-radius: 10px; }
.manage-actions { gap: 10px; }
.manage-actions .primary,.manage-actions .secondary,.pagination .secondary { font-size: .87rem; padding: 8px 13px; }
.manage-actions .danger { color: var(--danger); }
.pagination { justify-content: center; margin-top: 32px; font-size: .95rem; }
.status-tag { font-size: .8rem; font-weight: 600; border-radius: 6px; padding: 5px 9px; background: var(--bg-hover); color: var(--text-link); }
.status-tag.published { background: #def7ed; color: #086749; }
.status-tag.rejected { background: #ffe6ea; color: #a51b31; }
@media(max-width: 830px){
  .manage-row { padding: 16px; gap: 12px; }
  .manage-actions { width: 100%; }
  .manage-row img { width: 92px; }
  .manage-row .info { flex-basis: calc(100% - 115px); }
  .workspace-nav { gap: 14px; font-size: .85rem; }
  .pagination { gap: 8px; }
  .pagination .secondary { padding: 8px; }
}
</style>
