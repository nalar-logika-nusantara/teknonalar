<template>
  <Workspace title="Kelola pengguna" v-bind="state" @load="load">
    <template #actions>
      <form class="user-filters" role="search" @submit.prevent="load(1)">
        <input class="field" type="search" v-model.trim="query" maxlength="120" placeholder="Nama atau email" aria-label="Cari nama atau email" @search="load(1)">
        <select class="field" v-model="role" @change="load(1)" aria-label="Peran">
          <option value="">Semua peran</option>
          <option v-for="(label,key) in roleNames" :value="key" :key="key">{{ label }}</option>
        </select>
        <select class="field" v-model="status" @change="load(1)" aria-label="Status akun">
          <option value="">Semua status</option><option value="active">Aktif</option><option value="inactive">Nonaktif</option>
        </select>
        <button class="primary">Cari</button>
      </form>
    </template>
    <p v-if="notice" class="mb-4" role="status">{{ notice }}</p>
    <p v-if="!items.length" class="empty">Tidak ada pengguna yang cocok.</p>
    <div v-else class="manage-list user-list">
      <div v-for="user in items" :key="user.id" class="manage-row">
        <span class="initial">{{ user.name?.[0]?.toUpperCase() }}</span>
        <div class="info">
          <h2>{{ user.name }} <span class="role-label">{{ roleNames[user.role] || 'Member' }}</span></h2>
          <p>{{ user.email }} <strong v-if="!user.email_verified">· Belum terverifikasi</strong></p>
          <p v-if="user.created_at">Bergabung · {{ dateLabel(user.created_at, true) }}</p>
          <p>Terakhir masuk · {{ timestamp(user.last_login_at) }}</p>
          <p>{{ user.articles_count }} artikel · {{ user.comments_count }} komentar ·
            <RouterLink class="text-link" :to="{path:'/admin/activity', query:{user:user.id}}">Riwayat</RouterLink>
          </p>
        </div>
        <span :class="['status-tag',user.is_active ? 'published' : 'rejected']">{{ user.is_active ? 'Aktif' : 'Nonaktif' }}</span>
        <div v-if="user.role !== 'owner' && user.id !== authState.user?.id && (authState.isSuperAdmin || !user.is_admin)" class="manage-actions">
          <button v-if="authState.isSuperAdmin" class="secondary" @click="open(user,'role')">Ubah peran</button>
          <button class="secondary" @click="open(user,'status')">{{ user.is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
          <button v-if="authState.isSuperAdmin" class="secondary danger" @click="open(user,'delete')">Hapus</button>
        </div>
      </div>
    </div>
  </Workspace>
  <DialogPanel v-if="target" :title="action + ' pengguna?'" :busy="busy" @close="target = null">
    <p class="mb-4">{{ target.name }} · {{ target.email }}</p>
    <template v-if="mode === 'role'">
      <label>Peran baru
        <select class="field mt-2" v-model="newRole">
          <option v-for="(_,key) in permissions" :key="key" :value="key" :disabled="!target.email_verified && key !== 'member'">{{ roleNames[key] }}</option>
        </select>
      </label>
      <p class="mt-3 text-secondary">{{ target.email_verified ? permissions[newRole] : 'Verifikasi email diperlukan sebelum promosi.' }}</p>
    </template>
    <template v-if="mode === 'delete'">
      <p class="danger mb-4">Akun, artikel, dan komentar pengguna akan dihapus permanen.</p>
      <label class="flex gap-2 items-center"><input type="checkbox" v-model="backup">Unduh cadangan akun dan artikel sebelum menghapus</label>
    </template>
    <p role="alert" class="danger mt-3">{{ error }}</p>
    <div class="flex gap-3 justify-end mt-5">
      <button class="secondary" @click="target = null" :disabled="busy">Batal</button>
      <button class="primary" :disabled="busy || (mode === 'role' && newRole === target.role)" @click="apply">{{ mode === 'role' ? 'Simpan peran' : action }}</button>
    </div>
  </DialogPanel>
</template>
<script setup>
import { computed, ref } from 'vue'
import axios from 'axios'
import Workspace from './Workspace.vue'
import DialogPanel from './DialogPanel.vue'
import { authState } from '../authState'
import { dateLabel } from '../editorial'
import { permissions, roleNames, timestamp } from '../portal'
import { useListing } from '../composables/useListing'
const query = ref(''), role = ref(''), status = ref('')
const { state, items, load } = useListing(() => '/admin/users?' + new URLSearchParams({
  q: query.value, role: role.value, status: status.value
}))
const busy = ref(false), error = ref(''), notice = ref(''), target = ref(null)
const mode = ref(''), newRole = ref(''), backup = ref(false)
const action = computed(() => ({
  role: 'Ubah peran', delete: 'Hapus', status: target.value?.is_active ? 'Nonaktifkan' : 'Aktifkan'
})[mode.value])
function open(user, operation) {
  target.value = user
  mode.value = operation
  newRole.value = user.role
  backup.value = false
  error.value = notice.value = ''
}
async function apply() {
  const path = '/admin/users/' + target.value.id
  busy.value = true
  try {
    if (mode.value === 'role') {
      await axios.put(path + '/role', { role: newRole.value })
    } else if (mode.value === 'delete') {
      if (backup.value) {
        const { data } = await axios.get(path + '/backup')
        const href = URL.createObjectURL(new Blob([JSON.stringify(data,null,2)], { type:'application/json' }))
        const link = document.createElement('a')
        link.href = href
        link.download = 'cadangan-' + target.value.id + '.json'
        link.click()
        setTimeout(() => URL.revokeObjectURL(href), 1000)
      }
      await axios.delete(path)
    } else await axios.put(path + '/toggle-active', { is_active: !target.value.is_active })
    target.value = null
    notice.value = 'Daftar pengguna diperbarui.'
    await load(state.page)
  } catch (e) { error.value = e.response?.data?.message || 'Permintaan gagal. Periksa akses Anda dan coba lagi.' }
  finally { busy.value = false }
}
</script>
