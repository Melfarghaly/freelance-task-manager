<template>
  <div class="min-h-screen bg-gradient-to-br from-primary-600 via-primary-700 to-indigo-800 flex items-center justify-center p-4">
    <div class="w-full max-w-md">
      <!-- Logo -->
      <div class="text-center mb-8">
        <div class="w-16 h-16 bg-white rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-lg">
          <span class="text-3xl">✅</span>
        </div>
        <h1 class="text-3xl font-bold text-white">مدير المهام</h1>
        <p class="text-primary-200 mt-1 text-sm">نظام إدارة المشاريع والفواتير</p>
      </div>

      <!-- Form -->
      <div class="bg-white dark:bg-slate-800 rounded-3xl shadow-2xl p-8">
        <h2 class="text-xl font-bold text-slate-800 dark:text-white mb-6 text-center">تسجيل الدخول</h2>

        <form @submit.prevent="handleLogin" class="space-y-4">
          <div>
            <label class="label">البريد الإلكتروني</label>
            <input v-model="form.email" type="email" class="input" placeholder="example@email.com" required />
          </div>
          <div>
            <label class="label">كلمة المرور</label>
            <div class="relative">
              <input v-model="form.password" :type="showPass ? 'text' : 'password'" class="input pl-10" placeholder="••••••••" required />
              <button type="button" @click="showPass = !showPass" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                <span>{{ showPass ? '🙈' : '👁️' }}</span>
              </button>
            </div>
          </div>

          <div v-if="error" class="bg-red-50 border border-red-200 rounded-xl p-3 text-sm text-red-600">
            {{ error }}
          </div>

          <button type="submit" :disabled="loading" class="btn-primary w-full py-3 text-base">
            <span v-if="loading">جاري الدخول...</span>
            <span v-else>تسجيل الدخول</span>
          </button>
        </form>

        <div class="mt-6 p-4 bg-slate-50 dark:bg-slate-700 rounded-xl text-xs text-slate-500 dark:text-slate-400">
          <p class="font-medium mb-1">بيانات تجريبية:</p>
          <p>المدير: admin@taskmanager.com / password</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const router  = useRouter()
const auth    = useAuthStore()
const loading = ref(false)
const error   = ref('')
const showPass = ref(false)
const form    = reactive({ email: '', password: '' })

async function handleLogin() {
  loading.value = true
  error.value   = ''
  try {
    await auth.login(form)
    router.push(auth.isAdmin ? '/' : '/client')
  } catch (e) {
    error.value = e.response?.data?.message || 'حدث خطأ في تسجيل الدخول'
  } finally {
    loading.value = false
  }
}
</script>
