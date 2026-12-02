<script setup lang="ts">
const { brand } = useAppConfig()
</script>

<template>
  <div class="q-pa-xl text-center">
    <h1 class="text-h4">{{ brand.name }}</h1>
    <q-btn color="primary" label="Quasar works" />
  </div>
</template>
