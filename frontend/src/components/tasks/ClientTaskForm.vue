<template>
  <!-- Backdrop -->
  <Teleport to="body">
    <div v-if="modelValue"
         class="fixed inset-0 z-50 flex items-end justify-center"
         @click.self="close">

      <!-- Overlay -->
      <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="close"></div>

      <!-- Sheet -->
      <div class="relative w-full max-w-lg bg-white dark:bg-slate-900 rounded-t-3xl shadow-2xl
                  transform transition-transform duration-300 z-10"
           :class="modelValue ? 'translate-y-0' : 'translate-y-full'">

        <!-- Handle -->
        <div class="flex justify-center pt-3 pb-1">
          <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-slate-600"></div>
        </div>

        <!-- Header -->
        <div class="flex items-center justify-between px-5 py-3 border-b border-slate-100 dark:border-slate-800">
          <h2 class="text-lg font-bold text-slate-800 dark:text-white">مهمة جديدة</h2>
          <button @click="close"
                  class="w-8 h-8 flex items-center justify-center rounded-full bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400">
            ✕
          </button>
        </div>

        <!-- Form -->
        <div class="px-5 py-4 space-y-4 overflow-y-auto max-h-[75vh]">

          <!-- Title -->
          <div>
            <label class="label">عنوان المهمة <span class="text-red-500">*</span></label>
            <input v-model="form.title"
                   type="text"
                   placeholder="أدخل عنوان المهمة..."
                   class="input"
                   :class="{ 'border-red-400 focus:ring-red-400': errors.title }" />
            <p v-if="errors.title" class="text-xs text-red-500 mt-1">{{ errors.title }}</p>
          </div>

          <!-- Description -->
          <div>
            <label class="label">الوصف (اختياري)</label>
            <textarea v-model="form.description"
                      rows="3"
                      placeholder="أضف تفاصيل المهمة..."
                      class="input resize-none"></textarea>
          </div>

          <!-- ── Image Attachment ───────────────────────────── -->
          <div>
            <label class="label">صورة (اختياري)</label>

            <div v-if="!imagePreview"
                 @click="$refs.imgInput.click()"
                 class="border-2 border-dashed border-slate-300 dark:border-slate-600 rounded-2xl
                        flex flex-col items-center justify-center gap-2 py-6 cursor-pointer
                        hover:border-primary-400 hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
              <span class="text-3xl">🖼️</span>
              <p class="text-sm text-slate-500 dark:text-slate-400">اضغط لإرفاق صورة</p>
              <p class="text-xs text-slate-400">JPG · PNG · GIF · WEBP</p>
            </div>

            <div v-else class="relative rounded-2xl overflow-hidden">
              <img :src="imagePreview" alt="معاينة الصورة"
                   class="w-full max-h-48 object-cover rounded-2xl" />
              <button @click="removeImage"
                      class="absolute top-2 left-2 w-8 h-8 bg-red-500 text-white rounded-full
                             flex items-center justify-center shadow-md text-sm">
                ✕
              </button>
              <button @click="$refs.imgInput.click()"
                      class="absolute top-2 right-2 w-8 h-8 bg-white/80 dark:bg-slate-800/80 text-slate-700
                             dark:text-slate-300 rounded-full flex items-center justify-center shadow-md text-sm">
                🔄
              </button>
            </div>

            <input ref="imgInput" type="file" accept="image/*" class="hidden"
                   @change="onImagePick" />
          </div>

          <!-- ── Audio Recorder ─────────────────────────────── -->
          <div>
            <label class="label">تسجيل صوتي (اختياري)</label>

            <!-- No recording yet -->
            <div v-if="!audioBlob && !isRecording"
                 class="border-2 border-dashed border-slate-300 dark:border-slate-600 rounded-2xl
                        flex flex-col items-center justify-center gap-2 py-6">
              <button @click="startRecording"
                      class="w-16 h-16 rounded-full bg-primary-600 hover:bg-primary-700 text-white
                             flex items-center justify-center shadow-lg transition-colors active:scale-95">
                <span class="text-2xl">🎙️</span>
              </button>
              <p class="text-sm text-slate-500 dark:text-slate-400">اضغط للتسجيل</p>
              <p v-if="audioError" class="text-xs text-red-500 text-center">{{ audioError }}</p>
            </div>

            <!-- Recording in progress -->
            <div v-if="isRecording"
                 class="border-2 border-red-400 rounded-2xl flex flex-col items-center justify-center gap-3 py-6
                        bg-red-50 dark:bg-red-900/10">
              <!-- Animated bars -->
              <div class="flex gap-1 items-end h-8">
                <div v-for="i in 5" :key="i"
                     :style="{ animationDelay: `${i * 0.1}s` }"
                     class="w-1.5 bg-red-500 rounded-full animate-bounce"
                     :class="['h-' + [4,8,6,8,4][i-1]]"></div>
              </div>
              <p class="text-red-600 dark:text-red-400 font-semibold text-sm">
                🔴 جاري التسجيل... {{ recordingTime }}
              </p>
              <button @click="stopRecording"
                      class="px-6 py-2 rounded-xl bg-red-500 hover:bg-red-600 text-white text-sm font-medium
                             transition-colors active:scale-95">
                ⏹ إيقاف
              </button>
            </div>

            <!-- Recording done — preview + actions -->
            <div v-if="audioBlob && !isRecording"
                 class="border-2 border-emerald-400 rounded-2xl p-4 bg-emerald-50 dark:bg-emerald-900/10 space-y-3">
              <div class="flex items-center gap-2 text-emerald-700 dark:text-emerald-400 text-sm font-medium">
                <span>✅</span>
                <span>تم التسجيل ({{ recordingTime }})</span>
              </div>
              <audio controls :src="audioBlobUrl" class="w-full rounded-xl" />
              <div class="flex gap-2">
                <button @click="clearRecording"
                        class="flex-1 py-2 rounded-xl bg-slate-200 dark:bg-slate-700 text-slate-700
                               dark:text-slate-300 text-sm hover:bg-slate-300 transition-colors">
                  حذف التسجيل
                </button>
                <button @click="startRecording"
                        class="flex-1 py-2 rounded-xl bg-primary-100 dark:bg-primary-900/30 text-primary-700
                               dark:text-primary-400 text-sm hover:bg-primary-200 transition-colors">
                  إعادة التسجيل
                </button>
              </div>
            </div>
          </div>

          <!-- Error banner -->
          <div v-if="submitError"
               class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800
                      rounded-xl p-3 text-sm text-red-700 dark:text-red-400">
            {{ submitError }}
          </div>
        </div>

        <!-- Footer -->
        <div class="px-5 py-4 border-t border-slate-100 dark:border-slate-800 safe-bottom">
          <button @click="submit"
                  :disabled="submitting"
                  class="w-full py-3.5 rounded-2xl bg-primary-600 hover:bg-primary-700 disabled:opacity-60
                         text-white font-semibold text-base transition-colors flex items-center justify-center gap-2">
            <span v-if="submitting" class="animate-spin text-lg">⏳</span>
            <span>{{ submitting ? 'جاري الإرسال...' : 'إرسال المهمة' }}</span>
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { ref, computed, watch, onBeforeUnmount } from 'vue'
import { clientTaskApi } from '@/api'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
})
const emit = defineEmits(['update:modelValue', 'created'])

// ── Form state ─────────────────────────────────────────────────────
const form = ref({ title: '', description: '' })
const errors = ref({})
const submitting = ref(false)
const submitError = ref('')

// ── Image ──────────────────────────────────────────────────────────
const imgInput = ref(null)
const imageFile = ref(null)
const imagePreview = ref('')

function onImagePick(e) {
  const file = e.target.files[0]
  if (!file) return
  imageFile.value = file
  imagePreview.value = URL.createObjectURL(file)
  // Reset input so picking same file again works
  e.target.value = ''
}

function removeImage() {
  imageFile.value = null
  if (imagePreview.value) URL.revokeObjectURL(imagePreview.value)
  imagePreview.value = ''
}

// ── Audio Recorder ─────────────────────────────────────────────────
const isRecording = ref(false)
const audioBlob = ref(null)
const audioBlobUrl = ref('')
const audioError = ref('')
const recordingSeconds = ref(0)
let mediaRecorder = null
let recordingInterval = null
let audioChunks = []

const recordingTime = computed(() => {
  const m = Math.floor(recordingSeconds.value / 60)
  const s = recordingSeconds.value % 60
  return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`
})

async function startRecording() {
  audioError.value = ''
  clearRecording()

  try {
    const stream = await navigator.mediaDevices.getUserMedia({ audio: true })
    audioChunks = []

    // Pick best supported mime type
    const mimeType = ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg', 'audio/mp4']
      .find(m => MediaRecorder.isTypeSupported(m)) || ''

    mediaRecorder = new MediaRecorder(stream, mimeType ? { mimeType } : {})
    mediaRecorder.ondataavailable = (e) => { if (e.data.size > 0) audioChunks.push(e.data) }
    mediaRecorder.onstop = () => {
      const blob = new Blob(audioChunks, { type: mediaRecorder.mimeType || 'audio/webm' })
      audioBlob.value = blob
      audioBlobUrl.value = URL.createObjectURL(blob)
      // Stop all tracks
      stream.getTracks().forEach(t => t.stop())
    }
    mediaRecorder.start(250)
    isRecording.value = true
    recordingSeconds.value = 0
    recordingInterval = setInterval(() => recordingSeconds.value++, 1000)
  } catch (e) {
    audioError.value = 'تعذّر الوصول إلى الميكروفون. تأكد من منح الإذن.'
  }
}

function stopRecording() {
  if (mediaRecorder && mediaRecorder.state !== 'inactive') {
    mediaRecorder.stop()
  }
  isRecording.value = false
  clearInterval(recordingInterval)
}

function clearRecording() {
  stopRecording()
  if (audioBlobUrl.value) URL.revokeObjectURL(audioBlobUrl.value)
  audioBlob.value = null
  audioBlobUrl.value = ''
  recordingSeconds.value = 0
}

// ── Submit ──────────────────────────────────────────────────────────
function validate() {
  errors.value = {}
  if (!form.value.title.trim()) errors.value.title = 'العنوان مطلوب.'
  return Object.keys(errors.value).length === 0
}

async function submit() {
  if (!validate()) return
  submitting.value = true
  submitError.value = ''

  try {
    // 1. Create task
    const { data: task } = await clientTaskApi.store({
      title: form.value.title.trim(),
      description: form.value.description.trim() || null,
    })

    // 2. Upload image if picked
    if (imageFile.value) {
      await clientTaskApi.uploadAttachment(task.id, imageFile.value).catch(() => {})
    }

    // 3. Upload audio if recorded
    if (audioBlob.value) {
      const ext = audioBlob.value.type.includes('ogg') ? 'ogg'
        : audioBlob.value.type.includes('mp4') ? 'mp4' : 'webm'
      const audioFile = new File([audioBlob.value], `recording.${ext}`, { type: audioBlob.value.type })
      await clientTaskApi.uploadAttachment(task.id, audioFile).catch(() => {})
    }

    emit('created', task)
    close()
  } catch (e) {
    const msg = e.response?.data?.message || e.response?.data?.errors?.title?.[0]
    submitError.value = msg || 'حدث خطأ أثناء إرسال المهمة. حاول مجدداً.'
  } finally {
    submitting.value = false
  }
}

// ── Close / Reset ───────────────────────────────────────────────────
function close() {
  if (isRecording.value) stopRecording()
  emit('update:modelValue', false)
}

function resetForm() {
  form.value = { title: '', description: '' }
  errors.value = {}
  submitError.value = ''
  removeImage()
  clearRecording()
}

watch(() => props.modelValue, (val) => {
  if (val) resetForm()
})

onBeforeUnmount(() => {
  if (isRecording.value) stopRecording()
  if (imagePreview.value) URL.revokeObjectURL(imagePreview.value)
  if (audioBlobUrl.value) URL.revokeObjectURL(audioBlobUrl.value)
})
</script>

<style scoped>
.safe-bottom { padding-bottom: max(1rem, env(safe-area-inset-bottom)); }

/* Bouncy recording bars */
@keyframes bounce {
  0%, 100% { transform: scaleY(0.4); }
  50%       { transform: scaleY(1); }
}
.animate-bounce {
  animation: bounce 0.8s ease-in-out infinite;
}
</style>
