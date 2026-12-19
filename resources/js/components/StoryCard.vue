<template>
  <article class="story">
    <RouterLink :to="'/articles/' + story.id">
      <div class="story-cover">
        <span v-if="rank" class="story-rank"><span class="sr-only">Peringkat </span>{{ String(rank).padStart(2, '0') }}</span>
        <CoverImage :eager="featured" :src="story.image_url" :preview="featured ? undefined : story.preview_url" :category="story.category" sizes="(max-width: 560px) 100vw, (max-width: 900px) 48vw, 390px" />
      </div>
      <div class="story-copy">
      <div class="story-meta">
        <span class="topic">{{ story.category }}</span>
        <time :datetime="story.created_at">{{ dateLabel(story.created_at) }}</time>
        <span v-if="rank && story.weekly_views_count != null" class="weekly"><Icon name="eye" :size="15"/> {{ Number(story.weekly_views_count).toLocaleString('id-ID') }} kali dibaca</span>
        <span v-if="showRead && readArticles.includes(story.id)" class="read-label"><Icon name="check" :size="14"/> Dibaca</span>
      </div>
      <h3 :title="story.title">{{ story.title }}</h3>
      <p v-if="summary">{{ story.excerpt }}</p>
      <span v-if="featured" class="primary">Baca selengkapnya <Icon name="right" :size="17"/></span>
      </div>
    </RouterLink>
    <SaveButton :article="story" />
  </article>
</template>
<script setup>
import Icon from './Icon.vue'
import CoverImage from './CoverImage.vue'
import SaveButton from './SaveButton.vue'
import { dateLabel, readArticles } from '../editorial'
defineProps({ story: { type: Object, required: true }, rank: Number, featured: Boolean, summary: Boolean, showRead: Boolean })
</script>
