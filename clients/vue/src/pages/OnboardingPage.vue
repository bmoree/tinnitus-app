<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { Rocket, Bell, Sparkles } from 'lucide-vue-next'
import { Button } from '@/components/ui/button'

const router = useRouter()
const currentSlide = ref(0)

const slides = [
  { title: 'Welcome', description: 'Your all-in-one platform for getting things done.', icon: 'Rocket' },
  { title: 'Stay Connected', description: 'Real-time updates and notifications keep you in the loop.', icon: 'Bell' },
  { title: 'Premium Features', description: 'Unlock powerful tools with a subscription.', icon: 'Sparkles' },
]

const iconMap: Record<string, unknown> = { Rocket, Bell, Sparkles }

function completeOnboarding() {
  localStorage.setItem('hasCompletedOnboarding', 'true')
  router.push('/register')
}

function nextSlide() {
  if (currentSlide.value === slides.length - 1) {
    completeOnboarding()
  } else {
    currentSlide.value++
  }
}

function skip() {
  completeOnboarding()
}

// Touch/swipe support
let touchStartX = 0

function onTouchStart(e: TouchEvent) {
  touchStartX = e.touches[0].clientX
}

function onTouchEnd(e: TouchEvent) {
  const diff = touchStartX - e.changedTouches[0].clientX
  if (Math.abs(diff) > 50) {
    if (diff > 0 && currentSlide.value < slides.length - 1) {
      currentSlide.value++
    } else if (diff < 0 && currentSlide.value > 0) {
      currentSlide.value--
    }
  }
}
</script>

<template>
  <div
    class="min-h-screen flex flex-col items-center justify-center p-6 bg-background"
    @touchstart="onTouchStart"
    @touchend="onTouchEnd"
  >
    <!-- Icon -->
    <component :is="iconMap[slides[currentSlide].icon]" class="size-16 text-primary mb-6" />

    <!-- Title -->
    <h1 class="text-2xl font-bold mb-2">{{ slides[currentSlide].title }}</h1>

    <!-- Description -->
    <p class="text-muted-foreground text-center max-w-sm mb-8">{{ slides[currentSlide].description }}</p>

    <!-- Dot indicators -->
    <div class="flex gap-2 mb-8">
      <span
        v-for="(_, i) in slides"
        :key="i"
        class="size-2 rounded-full transition-colors"
        :class="i === currentSlide ? 'bg-primary' : 'bg-muted'"
      />
    </div>

    <!-- Next / Get Started button -->
    <Button class="w-full max-w-xs" @click="nextSlide">
      {{ currentSlide === slides.length - 1 ? 'Get Started' : 'Next' }}
    </Button>

    <!-- Skip link -->
    <button class="mt-4 text-sm text-muted-foreground hover:underline" @click="skip">
      Skip
    </button>
  </div>
</template>
