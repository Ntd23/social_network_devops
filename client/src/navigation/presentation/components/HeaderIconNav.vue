<!-- English description: Renders the compact mobile feed navigation strip for authenticated content routes. -->
<template>
  <nav class="icon-nav">
    <NuxtLink
      v-for="item in items"
      :key="item.label"
      :to="item.to"
      class="icon-nav__item"
      :class="{ 'icon-nav__item--active': item.active }"
      :aria-label="$t(item.label)"
      @click="handleNavigationClick($event, item.active)"
    >
      <Icon :name="item.icon.replace('-fill', '-bold')" class="icon-nav__icon" />
      <span
        v-if="item.logoBadge"
        class="icon-nav__logo-badge"
      >    
      </span>
      <div v-if="item.active" class="icon-nav__indicator" />
    </NuxtLink>
  </nav>
</template>

<script setup lang="ts">
import { appRoutes } from "#shared-kernel/application/constants/route-registry"

const route = useRoute()
const router = useRouter()
const loadingIndicator = useLoadingIndicator()

const items = computed(() => [
  {
    label: "navigation.headerIconNav.home",
    to: appRoutes.feed,
    icon: "i-ph-newspaper-clipping-fill",
    active: route.path === appRoutes.home || route.path === appRoutes.feed,
  },
  {
    label: "navigation.headerIconNav.nearby",
    to: appRoutes.searchNearby,
    icon: "i-ph-map-pin-fill",
    active: route.path === appRoutes.searchNearby,
  },
  {
    label: "navigation.headerIconNav.photos",
    to: { path: appRoutes.photos, query: { view: "feed" } },
    icon: "i-ph-image-fill",
    active: route.path === appRoutes.photos && route.query.view === "feed",
  },
  {
    label: "navigation.headerIconNav.reels",
    to: appRoutes.reels,
    icon: "i-ph-video-camera-fill",
    active: route.path === appRoutes.reels,
  },
  {
    label: "navigation.headerIconNav.products",
    to: appRoutes.products,
    icon: "i-ph-storefront-fill",
    active: route.path === appRoutes.products,
  },
])

async function handleNavigationClick(event: MouseEvent, isActive: boolean) {
  if (
    event.button !== 0
    || event.metaKey
    || event.ctrlKey
    || event.shiftKey
    || event.altKey
  ) {
    return
  }

  loadingIndicator.start({ force: true })

  if (!isActive) {
    return
  }

  event.preventDefault()
  window.scrollTo({ top: 0, left: 0, behavior: "auto" })
  await nextTick()

  window.setTimeout(() => {
    router.go(0)
  }, 0)
}
</script>

<style scoped>
.icon-nav {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 2px;
  padding: 6px;
  overflow-x: auto;
  scrollbar-width: none;
}

.icon-nav::-webkit-scrollbar {
  display: none;
}

.icon-nav__item {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 3px;
  flex: 1;
  max-width: 80px;
  padding: 8px 4px 10px;
  border-radius: 12px;
  text-decoration: none;
  color: var(--text-primary);
  transition: all 0.15s ease;
}

.icon-nav__item:hover {
  background: color-mix(in srgb, var(--bg-brand) 3%, transparent);
  color: var(--bg-brand);
}

.icon-nav__item--active {
  color: var(--bg-brand);
}

.icon-nav__icon {
  width: 22px;
  height: 22px;
  transition: transform 0.15s ease;
}

.icon-nav__item:hover .icon-nav__icon {
  transform: scale(1.08);
}

.icon-nav__label {
  font-size: 10px;
  font-weight: 600;
  line-height: 1;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 100%;
}

.icon-nav__item--active .icon-nav__label {
  font-weight: 700;
}

.icon-nav__logo-badge {
  position: absolute;
  right: 26px;
  top: 6px;
  display: inline-flex;
  height: 8px;
  width: 8px;
  align-items: center;
  justify-content: center;
  border-radius: 6px;
  background: var(--bg-brand);
  padding: 0 3px;
  font-size: 9px;
  font-weight: 800;
  color: #ffffff;
  box-shadow: 0 2px 6px color-mix(in srgb, var(--bg-brand) 25%, transparent);
}

.icon-nav__indicator {
  position: absolute;
  bottom: 2px;
  left: 50%;
  transform: translateX(-50%);
  width: 16px;
  height: 2.5px;
  border-radius: 999px;
  background: var(--bg-brand);
}
</style>
