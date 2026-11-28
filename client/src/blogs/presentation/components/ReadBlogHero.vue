<!-- English description: Displays a theme-aware blog article hero with cover, author, and engagement metadata. -->
<template>
  <header class="read-blog-hero">
    <div class="read-blog-hero__media">
      <div class="read-blog-hero__fallback" :style="{ background: article.imageFallback }" aria-hidden="true" />
      <img
        v-if="showCoverImage"
        :src="article.image"
        :alt="article.title"
        class="read-blog-hero__image"
        loading="eager"
        decoding="async"
        referrerpolicy="no-referrer"
        @error="imageFailed = true"
      />
    </div>

    <div class="read-blog-hero__content">
      <div class="read-blog-hero__meta">
        <span class="read-blog-hero__chip">
          <Icon name="i-ph-book-open-text-fill" class="read-blog-hero__chip-icon" />
          {{ article.categoryLabel }}
        </span>
      </div>

      <h1 id="read-blog-title" class="read-blog-hero__title">
        {{ article.title }}
      </h1>

      <p v-if="article.excerpt" class="read-blog-hero__excerpt">
        {{ article.excerpt }}
      </p>

      <div class="read-blog-hero__footer">
        <div class="read-blog-hero__author">
          <span class="read-blog-hero__avatar">
            <NuxtImg
              v-if="article.authorAvatarUrl"
              :src="article.authorAvatarUrl"
              :alt="article.author"
              class="read-blog-hero__avatar-image"
              width="84"
              height="84"
              sizes="42px"
              loading="lazy"
            />
            <Icon v-else name="i-ph-user-circle-fill" class="h-6 w-6" />
          </span>
          <span class="read-blog-hero__author-copy">
            <span class="read-blog-hero__author-name">{{ article.author }}</span>
            <span class="read-blog-hero__date">{{ article.publishedAt }}</span>
          </span>
        </div>

        <div class="read-blog-hero__stats" aria-label="Article statistics">
          <span>
            <Icon name="i-ph-eye-fill" class="read-blog-hero__stat-icon" />
            {{ $t("pages.readBlogPage.views", { count: formatCompact(article.views) }) }}
          </span>
          <span>
            <Icon name="i-ph-chat-circle-dots-fill" class="read-blog-hero__stat-icon" />
            {{ $t("pages.readBlogPage.responses", { count: formatCompact(article.commentsCount) }) }}
          </span>
        </div>
      </div>
    </div>
  </header>
</template>

<script setup lang="ts">
const props = defineProps<{
  article: {
    title: string
    excerpt: string
    categoryLabel: string
    author: string
    authorAvatarUrl: string
    publishedAt: string
    views: number
    commentsCount: number
    readMinutes: number
    image: string
    imageFallback: string
  }
  formatCompact: (value: number) => string
}>()

const imageFailed = ref(false)

watch(() => props.article.image, () => {
  imageFailed.value = false
}, { immediate: true })

const showCoverImage = computed(() => Boolean(props.article.image.trim()) && !imageFailed.value)
</script>

<style scoped>
.read-blog-hero {
  overflow: hidden;
  border: 1px solid var(--border-light);
  border-radius: var(--radius-lg);
  background: var(--bg-surface);
  box-shadow: var(--shadow-sm);
}

.read-blog-hero__media {
  position: relative;
  min-height: 260px;
  overflow: hidden;
  background: var(--bg-muted);
}

.read-blog-hero__fallback,
.read-blog-hero__image {
  position: absolute;
  inset: 0;
  height: 100%;
  width: 100%;
}

.read-blog-hero__image {
  object-fit: cover;
}

.read-blog-hero__content {
  min-width: 0;
  padding: 18px;
}

.read-blog-hero__meta,
.read-blog-hero__footer,
.read-blog-hero__author,
.read-blog-hero__stats,
.read-blog-hero__chip,
.read-blog-hero__stats > span {
  display: flex;
  align-items: center;
}

.read-blog-hero__meta {
  flex-wrap: wrap;
  gap: 8px;
}

.read-blog-hero__chip,
.read-blog-hero__stats > span {
  gap: 6px;
  border-radius: var(--radius-full);
  font-size: 12px;
  font-weight: 700;
}

.read-blog-hero__chip {
  background: color-mix(in srgb, var(--bg-brand) 6%, transparent);
  color: var(--bg-brand);
  padding: 7px 11px;
}

.read-blog-hero__chip--muted {
  background: var(--bg-muted);
  color: var(--text-secondary);
}

.read-blog-hero__chip-icon,
.read-blog-hero__stat-icon {
  display: block;
  flex: 0 0 auto;
  height: 14px;
  width: 14px;
}

.read-blog-hero__title {
  margin: 14px 0 0;
  color: var(--text-primary);
  font-size: 30px;
  font-weight: 800;
  letter-spacing: 0;
  line-height: 1.15;
  overflow-wrap: anywhere;
  word-break: break-word;
}

.read-blog-hero__excerpt {
  max-width: 760px;
  margin: 12px 0 0;
  color: var(--text-secondary);
  font-size: 15px;
  font-weight: 500;
  line-height: 1.7;
  overflow-wrap: anywhere;
}

.read-blog-hero__footer {
  flex-wrap: wrap;
  justify-content: space-between;
  gap: 14px;
  margin-top: 18px;
  border-top: 1px solid var(--border-light);
  padding-top: 16px;
}

.read-blog-hero__author {
  min-width: 0;
  gap: 10px;
}

.read-blog-hero__avatar {
  display: flex;
  overflow: hidden;
  height: 42px;
  width: 42px;
  flex: 0 0 42px;
  align-items: center;
  justify-content: center;
  border-radius: var(--radius-full);
  background: var(--bg-muted);
  color: var(--text-secondary);
}

.read-blog-hero__avatar-image {
  height: 100%;
  width: 100%;
  object-fit: cover;
}

.read-blog-hero__author-copy {
  min-width: 0;
}

.read-blog-hero__author-name,
.read-blog-hero__date {
  display: block;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.read-blog-hero__author-name {
  color: var(--text-primary);
  font-size: 13px;
  font-weight: 800;
}

.read-blog-hero__date {
  margin-top: 2px;
  color: var(--text-secondary);
  font-size: 12px;
  font-weight: 600;
}

.read-blog-hero__stats {
  flex: 0 0 auto;
  flex-wrap: wrap;
  gap: 8px;
}

.read-blog-hero__stats > span {
  background: var(--bg-muted);
  color: var(--text-secondary);
  padding: 8px 10px;
}

@media (min-width: 768px) {
  .read-blog-hero__media {
    min-height: 420px;
  }

  .read-blog-hero__content {
    padding: 24px;
  }

  .read-blog-hero__title {
    font-size: 42px;
  }
}
</style>
