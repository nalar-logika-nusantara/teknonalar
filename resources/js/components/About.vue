<template>
  <div class="about">
    <header>
      <div>
        <span class="text-link font-semibold">Tentang kami</span>
        <h1>TeknoNalar</h1>
        <p>Kami menulis berita, analisis, dan panduan teknologi dalam bahasa Indonesia. Dari cara kerja chip hingga keamanan akun, kami membahas bagaimana teknologi bekerja dan apa pengaruhnya bagi pembaca.</p>
      </div>
      <CoverImage src="/editorial/kode.webp" alt="Laptop dengan editor kode di meja kerja" eager/>
    </header>
    <section>
      <h2 class="section-title">Fokus Redaksi</h2>
      <div class="focus-list">
        <RouterLink v-for="(description,topic) in focus" :key="topic" :to="{path:'/news',query:{category:topic}}">
          <h3>{{ topic }}</h3><p>{{ description }}</p>
        </RouterLink>
      </div>
    </section>
    <section>
      <h2 class="section-title">Tim TeknoNalar</h2>
      <div class="team">
        <div><span class="initial">MY</span><div><h3>Mochamad Yazid Firdaus</h3><p>Desain UI/UX dan pengembangan konsep</p></div></div>
        <div><span class="initial">NR</span><div><h3>Nasir Rumaf</h3><p>Tim kreatif dan manajemen proyek</p></div></div>
      </div>
    </section>
    <Newsletter/>
  </div>
</template>
<script setup>
import CoverImage from './CoverImage.vue'
import Newsletter from './Newsletter.vue'
const focus = {
  'Teknologi': 'Perangkat, inovasi, dan kecerdasan buatan dalam kehidupan sehari-hari.',
  'Pemrograman': 'Tutorial dan catatan praktik untuk pengembang perangkat lunak.',
  'Cyber Security': 'Literasi keamanan digital dan perlindungan privasi.',
  'Sistem Digital': 'Jaringan, infrastruktur, dan layanan di balik aplikasi.'
}
</script>
<style scoped>
.about header,.focus-list,.team { display: grid; grid-template-columns: 1fr 1fr; gap: 24px 52px; align-items: center; }
.about header { padding-block: 12px; }
.about h1 { font-size: clamp(2.4rem,5vw,4rem); margin: 10px 0 16px; letter-spacing: -.055em; }
.about p { color: var(--text-secondary); margin-top: 6px; }
.about header p { font-size: 1.12rem; line-height: 1.75; }
.about header img { width: 100%; border-radius: 16px; }
.about section { margin-top: 48px; }
.about h2 { margin-bottom: 24px; }
.about h3 { font-size: 1.16rem; }
.focus-list a { border-top: 1px solid var(--border-color); padding-top: 18px; }
.focus-list a:hover { color: var(--text-link); }
.team>div { display: flex; gap: 14px; align-items: center; }
.team .initial { width: 50px; height: 50px; }
@media(max-width:760px){.about header,.focus-list,.team {grid-template-columns:1fr;}}
</style>
