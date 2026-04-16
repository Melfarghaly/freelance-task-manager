<template>
  <Teleport to="body">
    <Transition name="fade">
      <div v-if="modelValue" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-4 bg-black/50">
        <Transition name="slide-up">
          <div v-if="modelValue" :class="['bg-white dark:bg-slate-800 rounded-3xl shadow-2xl w-full', sizeClass]">
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 dark:border-slate-700">
              <h2 class="font-bold text-slate-800 dark:text-white">{{ title }}</h2>
              <button @click="$emit('update:modelValue', false)" class="p-2 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-xl text-slate-500">✕</button>
            </div>
            <div class="p-6 overflow-y-auto max-h-[70vh]">
              <slot />
            </div>
            <div v-if="$slots.footer" class="px-6 py-4 border-t border-slate-200 dark:border-slate-700">
              <slot name="footer" />
            </div>
          </div>
        </Transition>
      </div>
    </Transition>
  </Teleport>
</template>
<script setup>
defineProps({ modelValue: Boolean, title: String, size: { type: String, default: 'md' } })
defineEmits(['update:modelValue'])
const sizeClass = { sm: 'max-w-sm', md: 'max-w-lg', lg: 'max-w-2xl', xl: 'max-w-4xl' }
</script>
