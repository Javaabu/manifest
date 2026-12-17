<script setup lang="ts">
defineProps<{ title: string }>()
</script>

<template>
    <h1 data-frontend="vue-board">{{ title }}</h1>
</template>
