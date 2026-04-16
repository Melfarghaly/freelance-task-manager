import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { timerApi } from '@/api'

export const useTimerStore = defineStore('timer', () => {
  const activeLog  = ref(null)
  const elapsed    = ref(0)
  let interval     = null

  const isRunning  = computed(() => !!activeLog.value)
  const formattedTime = computed(() => {
    const h = Math.floor(elapsed.value / 3600)
    const m = Math.floor((elapsed.value % 3600) / 60)
    const s = elapsed.value % 60
    return `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`
  })

  async function checkActive() {
    try {
      const { data } = await timerApi.active()
      if (data.timer) {
        activeLog.value = data.timer
        const diff = Math.floor((Date.now() - new Date(data.timer.start_time)) / 1000)
        elapsed.value = diff
        startTick()
      }
    } catch {}
  }

  async function start(taskId) {
    const { data } = await timerApi.start(taskId)
    activeLog.value = data
    elapsed.value = 0
    startTick()
    return data
  }

  async function stop() {
    clearInterval(interval)
    const { data } = await timerApi.stop()
    activeLog.value = null
    elapsed.value = 0
    return data
  }

  function startTick() {
    clearInterval(interval)
    interval = setInterval(() => { elapsed.value++ }, 1000)
  }

  return { activeLog, elapsed, isRunning, formattedTime, checkActive, start, stop }
})
