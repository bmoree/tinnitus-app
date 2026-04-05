<script setup lang="ts">
import { ref } from 'vue'
import { Card, CardHeader, CardContent } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import DeleteAccountModal from '@/components/settings/DeleteAccountModal.vue'

const modalOpen = ref(false)
</script>

<template>
  <Card class="border-destructive/30">
    <CardHeader>
      <h2 class="text-lg font-semibold text-destructive">Danger Zone</h2>
    </CardHeader>
    <CardContent>
      <p class="text-sm text-muted-foreground mb-4">
        Permanently delete your account and all associated data. This action cannot be undone.
      </p>
      <Button variant="destructive" @click="modalOpen = true">
        Delete account
      </Button>
    </CardContent>

    <DeleteAccountModal v-model:open="modalOpen" />
  </Card>
</template>
