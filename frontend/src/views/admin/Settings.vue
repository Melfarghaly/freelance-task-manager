<template>
  <div class="space-y-6 max-w-xl mx-auto">
    <h2 class="text-xl font-bold text-slate-800 dark:text-white">الإعدادات</h2>

    <!-- Profile Card -->
    <div class="card space-y-4">
      <h3 class="font-semibold text-slate-700 dark:text-slate-300 flex items-center gap-2">
        <span>👤</span> بيانات الحساب
      </h3>
      <form @submit.prevent="saveProfile" class="space-y-4">
        <div class="flex justify-center">
          <div class="w-20 h-20 bg-primary-600 rounded-2xl flex items-center justify-center text-white text-3xl font-bold">
            {{ auth.user?.name?.[0] }}
          </div>
        </div>
        <div>
          <label class="label">الاسم الكامل</label>
          <input v-model="profile.name" class="input" />
        </div>
        <div>
          <label class="label">رقم الهاتف</label>
          <input v-model="profile.phone" class="input" placeholder="+966..." />
        </div>
        <div>
          <label class="label">سعر الساعة الافتراضي ($)</label>
          <div class="relative">
            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm">$</span>
            <input v-model="profile.hourly_rate" type="number" step="0.5" min="0" class="input pr-7" placeholder="50" />
          </div>
        </div>
        <div class="flex items-center justify-between p-3 bg-slate-50 dark:bg-slate-700 rounded-xl">
          <div>
            <p class="text-sm font-medium text-slate-700 dark:text-slate-300">إظهار الساعات للعملاء</p>
            <p class="text-xs text-slate-400">تحكم في ما يراه العملاء في فواتيرهم</p>
          </div>
          <button type="button" @click="profile.show_hours_to_client = !profile.show_hours_to_client"
                  :class="['relative w-12 h-6 rounded-full transition-colors', profile.show_hours_to_client ? 'bg-primary-600' : 'bg-slate-300']">
            <span :class="['absolute top-0.5 w-5 h-5 bg-white rounded-full shadow transition-all', profile.show_hours_to_client ? 'left-6' : 'left-0.5']"></span>
          </button>
        </div>
        <div v-if="profileMsg" :class="['p-3 rounded-xl text-sm', profileMsg.type === 'success' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700']">
          {{ profileMsg.text }}
        </div>
        <button type="submit" :disabled="savingProfile" class="btn-primary w-full">
          {{ savingProfile ? 'جاري الحفظ...' : 'حفظ البيانات' }}
        </button>
      </form>
    </div>

    <!-- Password Card -->
    <div class="card space-y-4">
      <h3 class="font-semibold text-slate-700 dark:text-slate-300 flex items-center gap-2">
        <span>🔐</span> تغيير كلمة المرور
      </h3>
      <form @submit.prevent="changePassword" class="space-y-4">
        <div>
          <label class="label">كلمة المرور الحالية</label>
          <input v-model="passForm.current_password" type="password" class="input" required />
        </div>
        <div>
          <label class="label">كلمة المرور الجديدة</label>
          <input v-model="passForm.password" type="password" class="input" minlength="8" required />
        </div>
        <div>
          <label class="label">تأكيد كلمة المرور</label>
          <input v-model="passForm.password_confirmation" type="password" class="input" required />
        </div>
        <div v-if="passMsg" :class="['p-3 rounded-xl text-sm', passMsg.type === 'success' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700']">
          {{ passMsg.text }}
        </div>
        <button type="submit" :disabled="savingPass" class="btn-primary w-full">
          {{ savingPass ? 'جاري التغيير...' : 'تغيير كلمة المرور' }}
        </button>
      </form>
    </div>

    <!-- Theme Card -->
    <div class="card space-y-3">
      <h3 class="font-semibold text-slate-700 dark:text-slate-300 flex items-center gap-2">
        <span>🎨</span> المظهر
      </h3>
      <div class="flex gap-3">
        <button @click="theme.isDark = false; theme.init(); saveTheme(false)"
                :class="['flex-1 p-4 rounded-xl border-2 transition-colors text-sm font-medium', !theme.isDark ? 'border-primary-500 bg-primary-50 text-primary-700' : 'border-slate-200 dark:border-slate-700']">
          ☀️ فاتح
        </button>
        <button @click="theme.isDark = true; theme.init(); saveTheme(true)"
                :class="['flex-1 p-4 rounded-xl border-2 transition-colors text-sm font-medium', theme.isDark ? 'border-primary-500 bg-primary-900/30 text-primary-400' : 'border-slate-200']">
          🌙 داكن
        </button>
      </div>
    </div>

    <!-- PWA Install -->
    <div v-if="deferredPrompt" class="card bg-gradient-to-l from-primary-600 to-indigo-600 text-white">
      <div class="flex items-center gap-4">
        <span class="text-3xl">📱</span>
        <div class="flex-1">
          <p class="font-bold">ثبّت التطبيق على جهازك</p>
          <p class="text-primary-100 text-sm">استخدمه كتطبيق موبايل بدون متصفح</p>
        </div>
        <button @click="installPWA" class="bg-white text-primary-700 px-4 py-2 rounded-xl text-sm font-medium hover:bg-primary-50">
          تثبيت
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted, onBeforeUnmount } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useThemeStore } from '@/stores/theme'
import { settingsApi } from '@/api'

const auth  = useAuthStore()
const theme = useThemeStore()

const savingProfile = ref(false)
const savingPass    = ref(false)
const profileMsg    = ref(null)
const passMsg       = ref(null)
const deferredPrompt = ref(null)

const profile = reactive({
  name:                  auth.user?.name || '',
  phone:                 auth.user?.phone || '',
  hourly_rate:           auth.user?.hourly_rate || 50,
  show_hours_to_client:  auth.user?.show_hours_to_client ?? true,
})

const passForm = reactive({ current_password: '', password: '', password_confirmation: '' })

function saveTheme(dark) {
  localStorage.setItem('theme', dark ? 'dark' : 'light')
  document.documentElement.classList.toggle('dark', dark)
}

async function saveProfile() {
  savingProfile.value = true; profileMsg.value = null
  try {
    const { data } = await settingsApi.update(profile)
    auth.updateUser(data)
    profileMsg.value = { type: 'success', text: 'تم حفظ البيانات بنجاح ✓' }
  } catch (e) {
    profileMsg.value = { type: 'error', text: e.response?.data?.message || 'حدث خطأ' }
  } finally {
    savingProfile.value = false
    setTimeout(() => { profileMsg.value = null }, 3000)
  }
}

async function changePassword() {
  if (passForm.password !== passForm.password_confirmation) {
    passMsg.value = { type: 'error', text: 'كلمتا المرور غير متطابقتين' }; return
  }
  savingPass.value = true; passMsg.value = null
  try {
    await settingsApi.changePassword(passForm)
    passMsg.value = { type: 'success', text: 'تم تغيير كلمة المرور بنجاح ✓' }
    Object.assign(passForm, { current_password: '', password: '', password_confirmation: '' })
  } catch (e) {
    passMsg.value = { type: 'error', text: e.response?.data?.message || 'حدث خطأ' }
  } finally {
    savingPass.value = false
    setTimeout(() => { passMsg.value = null }, 3000)
  }
}

async function installPWA() {
  if (!deferredPrompt.value) return
  deferredPrompt.value.prompt()
  await deferredPrompt.value.userChoice
  deferredPrompt.value = null
}

function handleBeforeInstall(e) { e.preventDefault(); deferredPrompt.value = e }

onMounted(() => {
  window.addEventListener('beforeinstallprompt', handleBeforeInstall)
})
onBeforeUnmount(() => {
  window.removeEventListener('beforeinstallprompt', handleBeforeInstall)
})
</script>
