import { defineStore } from 'pinia'
import { ref } from 'vue'
import { taskApi } from '@/api'

export const useTasksStore = defineStore('tasks', () => {
  const tasks      = ref([])
  const task       = ref(null)
  const loading    = ref(false)
  const pagination = ref(null)

  async function fetchTasks(params = {}) {
    loading.value = true
    try {
      const { data } = await taskApi.list(params)
      tasks.value      = data.data
      pagination.value = data
    } finally {
      loading.value = false
    }
  }

  async function fetchTask(id) {
    const { data } = await taskApi.show(id)
    task.value = data
    return data
  }

  async function createTask(payload) {
    const { data } = await taskApi.store(payload)
    tasks.value.unshift(data)
    return data
  }

  async function updateTask(id, payload) {
    const { data } = await taskApi.update(id, payload)
    const idx = tasks.value.findIndex(t => t.id === id)
    if (idx !== -1) tasks.value[idx] = data
    if (task.value?.id === id) task.value = data
    return data
  }

  async function deleteTask(id) {
    await taskApi.delete(id)
    tasks.value = tasks.value.filter(t => t.id !== id)
  }

  async function reorderTasks(items) {
    await taskApi.reorder(items)
  }

  // Group tasks by status for Kanban
  const kanbanColumns = () => ({
    todo:        tasks.value.filter(t => t.status === 'todo'),
    in_progress: tasks.value.filter(t => t.status === 'in_progress'),
    done:        tasks.value.filter(t => t.status === 'done'),
  })

  return { tasks, task, loading, pagination, fetchTasks, fetchTask, createTask, updateTask, deleteTask, reorderTasks, kanbanColumns }
})
