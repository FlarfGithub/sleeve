<script setup lang="ts">
const password = defineModel<string>('password', { required: true });
const confirmation = defineModel<string>('confirmation', { required: true });
</script>
<template>
  <label>Parolă nouă<input v-model="password" type="password" autocomplete="new-password" minlength="12" required /></label>
  <p>Minimum 12 caractere, cu litere mari și mici, o cifră și un simbol.</p>
  <label>Confirmă parola<input v-model="confirmation" type="password" autocomplete="new-password" required /></label>
  <p v-if="confirmation && password !== confirmation" role="alert">Parolele nu coincid.</p>
</template>
