<template>
  <ul class="activity-feed" v-if="items.length">
    <li v-for="item in items" :key="item.id">
      <span class="activity-icon"><Icon :name="icons[item.action] || 'activity'" :size="17"/></span>
      <div>
        <strong>{{ item.user?.name || (item.user_id ? 'Akun terhapus' : 'Sistem') }}</strong>
        <p>{{ actions[item.action] || item.action }}<template v-if="item.article_title"> · {{ item.article_title }}</template>
          <template v-else-if="item.detail"> · {{ item.detail }}</template>
          <template v-else-if="!['login','admin_login','login_failed','unauthorized_access'].includes(item.action)">
            · {{ types[item.model_type.split('\\').pop()] || 'Objek' }} #{{ item.model_id }}
          </template>
        </p>
      </div>
      <time :datetime="item.created_at" :title="timestamp(item.created_at)">{{ compact ? dateLabel(item.created_at) : timestamp(item.created_at) }}</time>
    </li>
  </ul>
  <p v-else class="text-muted py-6">Belum ada aktivitas yang sesuai.</p>
</template>
<script setup>
import Icon from './Icon.vue'
import { actions, timestamp } from '../portal'
import { dateLabel } from '../editorial'
defineProps({ items: Array, compact: Boolean })
const types = { User:'Akun', Article:'Artikel', Video:'Video', Comment:'Komentar' }
const icons = { create:'document', update:'write', delete:'trash', approve:'check', comment:'chat', role_change:'users', login:'user', upload:'play' }
</script>
