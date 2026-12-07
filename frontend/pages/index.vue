<script setup lang="ts">
const { token } = useAuth()
await navigateTo(token.value ? '/dashboard' : '/login', { replace: true })
</script>

<template>
  <div />
</template>
