export const roleNames = {
  member: 'Member', vip: 'VIP Member', editor: 'Editor', admin: 'Admin', owner: 'Owner'
}

export const permissions = {
  member: 'Menulis, mengirim naskah untuk ditinjau, dan berkomentar.',
  vip: 'Hak Member dengan prioritas dalam antrean tinjauan redaksi.',
  editor: 'Meninjau, menerbitkan, atau menolak naskah penulis lain.',
  admin: 'Mengelola konten, video, komentar, status anggota, dan memantau aktivitas.'
}

export const actions = {
  role_change: 'Perubahan peran', status_change: 'Perubahan status', login: 'Masuk',
  login_failed: 'Gagal masuk', admin_login: 'Autentikasi lama', unauthorized_access: 'Akses ditolak',
  create: 'Penulisan', update: 'Penyuntingan', approve: 'Persetujuan', reject: 'Penolakan',
  restore: 'Pemulihan', delete: 'Penghapusan', upload: 'Unggahan', comment: 'Komentar baru'
}

const formatter = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' })
export const timestamp = value => value ? formatter.format(new Date(value)) : 'Belum pernah'
