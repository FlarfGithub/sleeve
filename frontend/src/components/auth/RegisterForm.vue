<script setup lang="ts">
import { ref } from 'vue';
import { apiClient } from '../../api/apiClient';
import { useAuth } from '../../composables/useAuth';
import CaptchaField from './CaptchaField.vue';
import NewPassword from './NewPassword.vue';

const emit = defineEmits<{ success: [message: string] }>();
const { attempt } = useAuth();
const retry = ref(0);
const form = ref({name:'', email:'', password:'', password_confirmation:'', terms_accepted:false, captcha_token:''});
function submit() {
  attempt(async () => {
    try { emit('success', (await apiClient.register(form.value)).message); }
    finally { form.value.captcha_token = ''; retry.value++; }
  });
}
</script>
<template>
  <form @submit.prevent="submit">
    <label>Nume complet<input v-model.trim="form.name" autocomplete="name" required maxlength="255" /></label>
    <label>Email<input v-model.trim="form.email" type="email" autocomplete="username" required /></label>
    <NewPassword v-model:password="form.password" v-model:confirmation="form.password_confirmation" />
    <label class="check"><input v-model="form.terms_accepted" type="checkbox" required />Accept termenii și politica de confidențialitate.</label>
    <CaptchaField v-model="form.captcha_token" :key="retry" />
    <button class="primary" :disabled="!form.captcha_token || form.password !== form.password_confirmation">Creează cont</button>
  </form>
</template>
