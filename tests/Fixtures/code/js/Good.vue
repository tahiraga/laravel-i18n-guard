<template>
  <h1>{{ $t('menu.home') }}</h1>
</template>

<script setup>
import { useI18n } from 'vue-i18n'

const { t } = useI18n()
const heading = t('menu.home')
</script>
