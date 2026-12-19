<template>
  <svg aria-hidden="true" :width="size" :height="size" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
    <path :d="paths[name]" :fill="filled ? 'currentColor' : 'none'"/>
  </svg>
</template>

<script setup>
defineProps({ name: String, size: { type: Number, default: 20 }, filled: Boolean })
const paths = {
  chart: 'M4 20v-6m7 6V9m7 11V4',
  users: 'M14 8a4 4 0 1 1-8 0 4 4 0 1 1 8 0ZM2 21v-2q0-5 8-5t8 5v2M17 4a4 4 0 0 1 0 8m2 3q3 1 3 5',
  review: 'M12 2 3 6v6q0 6 9 10 9-4 9-10V6ZM8 12l3 3 5-6',
  activity: 'M2 12h5l3-9 4 18 3-9h5',
  document: 'M5 2h9l5 5v15H5ZM14 2v6h5M9 12h6m-6 4h6',
  chat: 'M21 11a9 8 0 0 1-9 8q-2 0-4-.8L3 21l1.4-5.5A9 8 0 1 1 21 11Z',
  layers: 'm2 7 10-5 10 5-10 5ZM2 12l10 5 10-5M2 17l10 5 10-5',
  search: 'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0Zm-2 5 6 6',
  moon: 'M20.9 13A9 9 0 1 1 11 3.1 7.1 7.1 0 0 0 20.9 13Z',
  sun: 'M16 12a4 4 0 1 1-8 0 4 4 0 1 1 8 0ZM12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.4 1.4m11.2 11.2L19 19M5 19l1.4-1.4M17.6 6.4 19 5',
  bookmark: 'M5 5q0-2 2-2h10q2 0 2 2v16l-7-4-7 4Z',
  user: 'M16 7.5a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM4.5 21v-1a6 6 0 0 1 6-6h3a6 6 0 0 1 6 6v1',
  clock: 'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0ZM12 7v5l3 2',
  trend: 'M2 17l7.5-7.5L14 14l8-8m-7 0h7v7',
  fire: 'M12 22a8 8 0 0 1-8-8c0-3 1.5-5 3.7-7-.2 2 .6 3.5 1.8 4.2C12 8 12.6 5 11.5 2 15 3 20 8 20 14a8 8 0 0 1-8 8Z',
  right: 'm9 5 7 7-7 7', left: 'm15 5-7 7 7 7', down: 'm6 9 6 6 6-6',
  close: 'm6 6 12 12M6 18 18 6', menu: 'M3 6h18M3 12h18M3 18h18',
  write: 'M15.5 5.5l3 3M4 20l4-1L21 6l-3-3L5 16Z',
  play: 'M6 4v16l14-8Z',
  mail: 'M5 4h14q3 0 3 3v10q0 3-3 3H5q-3 0-3-3V7q0-3 3-3ZM3 6l9 7 9-7',
  copy: 'M10 8h9q2 0 2 2v9q0 2-2 2h-9q-2 0-2-2v-9q0-2 2-2ZM15 4V3H5Q3 3 3 5v10h1',
  image: 'M5 3h14q2 0 2 2v14q0 2-2 2H5q-2 0-2-2V5q0-2 2-2ZM3 17l6-6 5 5 3-3 4 4M16 8a1.4 1.4 0 1 1-2.8 0A1.4 1.4 0 1 1 16 8Z',
  trash: 'M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15m-9 4v7m4-7v7',
  bell: 'M18 9a6 6 0 1 0-12 0c0 5-3 6-3 8h18c0-2-3-3-3-8ZM10 20q2 2 4 0',
  check: 'M4 12l5 5L20 6',
  eye: 'M2 12q10-16 20 0-10 16-20 0ZM15 12a3 3 0 1 0-6 0 3 3 0 1 0 6 0Z',
  grid: 'M3 3h7v7H3ZM14 3h7v7h-7ZM3 14h7v7H3ZM14 14h7v7h-7Z',
}
</script>
