import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { notifApi } from '@/api'
import { getEcho, destroyEcho } from '@/lib/echo'

export const useNotificationsStore = defineStore('notifications', () => {
  const notifications = ref([])
  const unreadCount   = computed(() => notifications.value.filter(n => !n.read_at).length)

  // ── Fetch from DB ────────────────────────────────────────────────
  async function fetch() {
    const { data } = await notifApi.list()
    notifications.value = data
  }

  async function markRead(id) {
    await notifApi.read(id)
    const n = notifications.value.find(n => n.id === id)
    if (n) n.read_at = new Date().toISOString()
  }

  async function markAllRead() {
    await notifApi.readAll()
    notifications.value.forEach(n => { n.read_at = new Date().toISOString() })
  }

  // ── Real-time push (called by Echo listener) ─────────────────────
  function push(notification) {
    // Wrap in a DB-notification envelope so the UI renders identically
    notifications.value.unshift({
      id:         crypto.randomUUID(),
      type:       notification.type || 'broadcast',
      read_at:    null,
      created_at: new Date().toISOString(),
      data:       notification,
    })
    _tryBrowserNotif(notification)
  }

  // ── Connect Echo to user's private channel ───────────────────────
  function connect(userId, authToken) {
    try {
      const echo = getEcho(authToken)
      echo
        .private(`App.Models.User.${userId}`)
        .notification((notif) => push(notif))
    } catch (e) {
      // Pusher not configured yet — silently skip
      console.warn('[Echo] Could not connect:', e.message)
    }
  }

  function disconnect() {
    destroyEcho()
  }

  // ── Browser push notification ────────────────────────────────────
  function _tryBrowserNotif(notif) {
    if (!('Notification' in window) || Notification.permission !== 'granted') return
    new Notification(notif.title || 'إشعار جديد', {
      body: notif.message || '',
      icon: '/favicon.svg',
    })
  }

  return {
    notifications,
    unreadCount,
    fetch,
    markRead,
    markAllRead,
    push,
    connect,
    disconnect,
  }
})
