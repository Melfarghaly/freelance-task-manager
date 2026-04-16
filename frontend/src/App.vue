<template>
  <router-view v-slot="{ Component }">
    <transition name="fade" mode="out-in">
      <component :is="Component" />
    </transition>
  </router-view>
</template>

<script setup>
import { onMounted } from 'vue'
import { useThemeStore } from '@/stores/theme'
import { useTimerStore } from '@/stores/timer'
import { useAuthStore } from '@/stores/auth'

const theme = useThemeStore()
const timer = useTimerStore()
const auth  = useAuthStore()

onMounted(() => {
  theme.init()
  if (auth.isAuthenticated && auth.isAdmin) {
    timer.checkActive()
  }
})
</script>
