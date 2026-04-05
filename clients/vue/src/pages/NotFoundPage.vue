<template>
  <div class="min-h-screen flex items-center justify-center bg-background">
    <div class="text-center">
      <h1 class="text-6xl font-bold text-foreground">404</h1>
      <p class="text-lg text-muted-foreground mt-2">Page not found</p>
      <RouterLink
        to="/dashboard"
        class="mt-6 inline-block text-sm font-semibold text-foreground hover:underline"
      >
        Back to Dashboard
      </RouterLink>
    </div>
  </div>
</template>
