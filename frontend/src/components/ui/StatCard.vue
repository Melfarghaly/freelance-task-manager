<template>
  <div :class="['card flex items-center gap-4', colorClasses[color]]">
    <div class="text-3xl">{{ icon }}</div>
    <div class="min-w-0">
      <p class="text-xs text-slate-500 dark:text-slate-400">{{ label }}</p>
      <p v-if="!loading" class="text-xl font-bold text-slate-800 dark:text-white truncate">{{ value }}</p>
      <div v-else class="h-6 bg-slate-200 dark:bg-slate-700 rounded animate-pulse w-20 mt-1"></div>
    </div>
  </div>
</template>
<script setup>
defineProps({ icon: String, label: String, value: String, color: String, loading: Boolean })
const colorClasses = {
  blue: 'border-l-4 border-blue-500',
  emerald: 'border-l-4 border-emerald-500',
  purple: 'border-l-4 border-purple-500',
  amber: 'border-l-4 border-amber-500',
}
</script>
