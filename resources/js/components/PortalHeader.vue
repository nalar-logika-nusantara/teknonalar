<template>
  <header class="portal-heading">
    <p>{{ roleNames[authState.user?.role] }}</p>
    <h1>Portal admin</h1>
    <nav aria-label="Portal admin">
      <RouterLink to="/admin"><Icon name="chart"/>Ringkasan</RouterLink>
      <RouterLink v-if="authState.isAdmin" to="/admin/users"><Icon name="users"/>Pengguna</RouterLink>
      <RouterLink to="/admin/pending-articles"><Icon name="review"/>Moderasi</RouterLink>
      <RouterLink v-if="authState.isAdmin" to="/admin/edition"><Icon name="layers"/>Redaksi &amp; iklan</RouterLink>
      <RouterLink v-if="authState.isAdmin" to="/admin/activity"><Icon name="activity"/>Aktivitas</RouterLink>
    </nav>
  </header>
</template>
<script setup>
import Icon from './Icon.vue'
import { authState } from '../authState'
import { roleNames } from '../portal'
import '../../css/portal.css'
</script>
