<script setup lang="ts">
import { ref } from 'vue';
import { useAuth } from '../../composables/useAuth';
import CaptchaField from './CaptchaField.vue';

const emit = defineEmits<{ success: []; navigate: [page: 'register' | 'forgot' | 'resend'] }>();
const { attempt, loading, login, verify2FA, error } = useAuth();
const email = ref(''), password = ref(''), captcha = ref(''), code = ref('');
const remember = ref(false), challenge = ref(''), retry = ref(0);
function submit() {
  attempt(async () => {
    if (challenge.value) {
      await verify2FA(challenge.value, code.value, remember.value);
    } else {
      try {
        challenge.value = await login({email: email.value, password: password.value, remember: remember.value, captcha_token: captcha.value}) || '';
        password.value = '';
      } finally { captcha.value = ''; retry.value++; }
      if (challenge.value) return;
    }
    emit('success');
  });
}
</script>
<template>
  <form @submit.prevent="submit">
    <template v-if="!challenge">
      <label>Email<input v-model.trim="email" type="email" autocomplete="username" required /></label>
      <label>Parolă<input v-model="password" type="password" autocomplete="current-password" required /></label>
      <label class="check"><input v-model="remember" type="checkbox" />Ține-mă minte 30 de zile</label>
      <CaptchaField v-model="captcha" :key="retry" />
      <button class="primary" :disabled="loading || !captcha">Autentificare</button>
      <button type="button" @click="emit('navigate', 'forgot')">Ai uitat parola?</button>
      <button type="button" @click="emit('navigate', 'resend')">Retrimite emailul de verificare</button>
      <button type="button" @click="emit('navigate', 'register')">Creează cont</button>
    </template>
    <template v-else>
      <label>Cod 2FA sau cod de recuperare<input v-model.trim="code" autocomplete="one-time-code" maxlength="32" required /></label>
      <button class="primary">Verifică codul</button>
      <button type="button" @click="challenge = ''; code = ''; error = ''">Înapoi</button>
    </template>
  </form>
</template>
