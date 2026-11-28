<!-- Description: Thin Nuxt route wrapper for the backend-backed community group detail screen. -->
<template>
  <CommunityPresentationGroupDetailPage />
</template>

<script setup lang="ts">
import CommunityPresentationGroupDetailPage from "../../../src/community/presentation/pages/GroupDetailPage.vue"
import { usePublicSeoMeta } from "../../../src/seo/application/composables/usePublicSeoMeta"
import { createApiPublicSeoRepository } from "../../../src/seo/infrastructure/repositories/ApiPublicSeoRepository"

definePageMeta({
  layout: "default",
  publicContent: true,
  hideLeftSidebar: true,
})

const route = useRoute()
const slug = computed(() => String(route.params.name || ""))
const seoRepository = createApiPublicSeoRepository()
const { data: seoMeta } = await useAsyncData(
  () => `seo:group:${slug.value}`,
  () => slug.value
    ? seoRepository.getPublicSeo({ routeType: "group", identifier: slug.value })
    : Promise.resolve(null),
  {
    watch: [slug],
    default: () => null,
  },
)

usePublicSeoMeta(seoMeta)
</script>
