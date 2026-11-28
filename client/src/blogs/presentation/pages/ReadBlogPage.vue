<!-- English description: Composes the themed blog-reading experience with article, comments, and related content. -->
<template>
  <div class="read-blog-page mt-2">
    <div
      class="read-blog-page__progress"
      :style="{ width: `${readingProgress}%` }"
      role="progressbar"
      :aria-valuenow="readingProgress"
      aria-valuemin="0"
      aria-valuemax="100"
      aria-label="Reading progress"
    />

    <div v-if="isLoading" class="read-blog-page__state" role="status" aria-live="polite">
      <Icon name="i-ph-circle-notch" class="read-blog-page__state-icon" />
      <span>{{ $t("pages.readBlogPage.loading") }}</span>
    </div>

    <UAlert
      v-else-if="articleNotFound || !article"
      color="warning"
      variant="soft"
      icon="i-ph-warning-circle-fill"
      class="read-blog-page__alert"
    >
      {{ $t("pages.readBlogPage.notFound") }}
    </UAlert>

    <template v-else>
      <BlogsReadBlogHero
        :article="article"
        :format-compact="formatCompact"
      />

      <div class="read-blog-page__layout">
        <BlogsReadBlogMain
          class="read-blog-page__main"
          :article="article"
          :liked="liked"
          :displayed-likes="displayedLikes"
          :comments="comments"
          :comments-loading="commentsLoading"
          :commenting="commenting"
          :current-user-name="currentUserName"
          :current-user-avatar-url="currentUserAvatarUrl"
          :comment-action-repository="commentActionRepository"
          :format-compact="formatCompact"
          @toggle-like="liked = !liked"
          @open-share="shareOpen = true"
          @add-comment="addComment"
        />

        <BlogsReadBlogSidebar
          class="read-blog-page__sidebar"
          :article="article"
          :popular-articles="popularArticles"
        />
      </div>

      <ClientOnly>
        <FeedShareModal
          :open="shareOpen"
          :can-share="canShare"
          :share-url="shareUrl"
          :blog="{
            id: article.id,
            title: article.title,
            description: article.excerpt,
            imageUrl: article.image,
            href: shareUrl,
            author: article.author,
            authorAvatarUrl: article.authorAvatarUrl,
          }"
          :post="{
            author: article.author,
            text: article.title,
            authorAvatar: article.authorAvatarUrl,
          }"
          @close="shareOpen = false"
        />
      </ClientOnly>
    </template>
  </div>
</template>

<script setup lang="ts">
import BlogsReadBlogHero from "../components/ReadBlogHero.vue"
import BlogsReadBlogMain from "../components/ReadBlogMain.vue"
import BlogsReadBlogSidebar from "../components/ReadBlogSidebar.vue"
import FeedShareModal from "../../../feed/presentation/components/ShareModal.vue"
import { useReadBlogPageVM } from "../../application/view-models/useReadBlogPageVM"

const {
  article,
  articleNotFound,
  liked,
  shareOpen,
  comments,
  commentsLoading,
  commenting,
  displayedLikes,
  popularArticles,
  shareUrl,
  formatCompact,
  addComment,
  readingProgress,
  isLoading,
  currentUserName,
  currentUserAvatarUrl,
  canShare,
  commentActionRepository,
} = useReadBlogPageVM()
</script>

<style scoped>
.read-blog-page {
  min-width: 0;
  overflow-x: clip;
  padding-bottom: 44px;
}

.read-blog-page__progress {
  position: fixed;
  left: 0;
  top: 0;
  z-index: 50;
  height: 3px;
  background: linear-gradient(90deg, var(--bg-brand-hover), var(--bg-brand));
  transition: width var(--duration-fast) var(--ease-default);
}

.read-blog-page__state,
.read-blog-page__alert {
  border: 1px solid var(--border-light);
  border-radius: var(--radius-lg);
  background: var(--bg-surface);
  box-shadow: var(--shadow-sm);
}

.read-blog-page__state {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  min-height: 240px;
  color: var(--text-secondary);
  font-size: 13px;
  font-weight: 700;
}

.read-blog-page__state-icon {
  height: 18px;
  width: 18px;
  animation: read-blog-spin calc(var(--duration-slow) * 3) linear infinite;
}

.read-blog-page__layout {
  display: grid;
  min-width: 0;
  gap: 18px;
  margin-top: 18px;
}

.read-blog-page__main {
  min-width: 0;
}

.read-blog-page__sidebar {
  min-width: 0;
}

@keyframes read-blog-spin {
  to {
    transform: rotate(360deg);
  }
}

@media (min-width: 1024px) {
  .read-blog-page__layout {
    grid-template-columns: minmax(0, 1fr) 320px;
    align-items: start;
  }

  .read-blog-page__sidebar {
    position: sticky;
    top: 82px;
  }
}
</style>
