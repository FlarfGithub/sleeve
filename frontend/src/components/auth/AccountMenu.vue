<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { CircleUserRound, LogOut, ShieldCheck, X } from '@lucide/vue';
import { apiClient } from '../../api/apiClient';
import { useAuth } from '../../composables/useAuth';
import LoginForm from './LoginForm.vue';
import RegisterForm from './RegisterForm.vue';
import CaptchaField from './CaptchaField.vue';
import NewPassword from './NewPassword.vue';

const titles = {
  login: 'Autentificare', register: 'Creează cont', forgot: 'Ai uitat parola?',
  resend: 'Retrimite verificarea', verify: 'Confirmă adresa de email', reset: 'Resetează parola',
  account: 'Contul meu', change: 'Schimbă parola', enable: 'Activează 2FA',
  confirm: 'Confirmă configurarea', disable: 'Dezactivează 2FA',
  regenerate: 'Înlocuiește codurile', codes: 'Coduri de recuperare',
};
type Page = keyof typeof titles;
const { user, loading, error, attempt, checkAuth, logout } = useAuth();
const start = computed(() => user.value ? 'account' : 'login');
const page = ref<Page>('login'), open = ref(false), notice = ref('');
const trigger = ref<HTMLButtonElement>(), panel = ref<HTMLElement>();
const email = ref(''), captcha = ref(''), retry = ref(0), token = ref('');
const current = ref(''), password = ref(''), confirmation = ref(''), code = ref('');
const secret = ref(''), codes = ref<string[]>([]);

function navigate(to: Page, message = '') {
  current.value = password.value = confirmation.value = code.value = captcha.value = '';
  email.value = token.value = error.value = '';
  if (to !== 'confirm') secret.value = '';
  if (to !== 'codes') codes.value = [];
  notice.value = message;
  page.value = to;
  nextTick(() => { if (panel.value) { panel.value.scrollTop = 0; panel.value.focus(); } });
}
function show(to: Page) {
  open.value = true;
  navigate(to);
}
function close() {
  open.value = false;
  navigate(start.value);
  nextTick(() => trigger.value?.focus());
}
function done(message: string) { navigate(start.value, message); }
function emailLink() {
  const [action, query] = location.hash.slice(1).split('?');
  if (action !== 'reset-password' && action !== 'verify-email') return;
  const params = new URLSearchParams(query);
  history.replaceState(history.state, '', location.pathname + location.search);
  show(action === 'reset-password' ? 'reset' : 'verify');
  token.value = params.get('token') || '';
  email.value = params.get('email') || '';
}
function storageChanged(event: StorageEvent) {
  if (event.key !== 'auth_token' || sessionStorage.getItem('auth_token')) return;
  close();
  user.value = null;
  attempt(checkAuth);
}
onMounted(() => {
  emailLink();
  attempt(checkAuth);
  window.addEventListener('hashchange', emailLink);
  window.addEventListener('storage', storageChanged);
});
onUnmounted(() => {
  window.removeEventListener('hashchange', emailLink);
  window.removeEventListener('storage', storageChanged);
});
watch(user, (value, previous) => {
  if (previous && !value && open.value) navigate('login', error.value);
});
watch(error, value => { if (value && panel.value) panel.value.scrollTop = 0; });

function submit() {
  attempt(async () => {
    switch (page.value) {
      case 'forgot': case 'resend': {
        try {
          const result = page.value === 'forgot'
            ? await apiClient.forgotPassword(email.value, captcha.value)
            : await apiClient.resendVerification(email.value, captcha.value);
          done(result.message);
        } finally { captcha.value = ''; retry.value++; }
        break;
      }
      case 'verify': done((await apiClient.verifyEmail(token.value)).message); break;
      case 'reset': {
        const result = await apiClient.resetPassword(token.value, email.value, password.value, confirmation.value);
        if (user.value?.email === email.value.toLowerCase()) {
          apiClient.clearToken();
          user.value = null;
        }
        done(result.message);
        break;
      }
      case 'change': done((await apiClient.changePassword(current.value, password.value, confirmation.value)).message); break;
      case 'enable':
        secret.value = (await apiClient.enable2FA(current.value)).secret;
        navigate('confirm');
        break;
      case 'confirm': case 'regenerate': {
        const result = page.value === 'confirm'
          ? await apiClient.confirm2FA(code.value)
          : await apiClient.regenerateRecoveryCodes(current.value, code.value);
        codes.value = result.recovery_codes;
        if (user.value) user.value.two_factor_enabled = true;
        navigate('codes');
        break;
      }
      case 'disable': {
        const result = await apiClient.disable2FA(current.value, code.value);
        if (user.value) user.value.two_factor_enabled = false;
        done(result.message);
        break;
      }
    }
  });
}
</script>

<template>
  <button ref="trigger" aria-haspopup="dialog" :disabled="loading" @click="show(start)">
    <CircleUserRound />{{ user ? 'Contul meu' : 'Autentificare' }}
  </button>
  <!-- hCaptcha appends its challenge iframe to body, outside the panel. -->
  <Teleport to="body">
    <div v-if="open" class="account-shade" @keydown.esc="!loading && close()">
      <div ref="panel" class="account" tabindex="-1" role="dialog" aria-labelledby="account-title" aria-modal="true">
        <div class="account-title">
          <h2 id="account-title">{{ titles[page] }}</h2>
          <button aria-label="Închide" title="Închide" :disabled="loading" @click="close"><X /></button>
        </div>
        <p role="alert" v-if="error">{{ error }}</p>
        <p role="status" v-if="notice">{{ notice }}</p>
        <fieldset :disabled="loading" :aria-busy="loading">
          <LoginForm v-if="page === 'login'" @success="close" @navigate="navigate" />
          <RegisterForm v-else-if="page === 'register'" @success="done" />
          <template v-else-if="page === 'account' && user">
            <strong>{{ user.name }}</strong><p>{{ user.email }}</p>
            <button @click="navigate('change')">Schimbă parola</button>
            <template v-if="user.two_factor_enabled">
              <button @click="navigate('regenerate')">Înlocuiește codurile de recuperare</button>
              <button @click="navigate('disable')">Dezactivează 2FA</button>
            </template>
            <button v-else @click="navigate('enable')"><ShieldCheck />Activează 2FA</button>
            <button class="primary" @click="attempt(async () => { await logout(); close(); })"><LogOut />Deconectare</button>
          </template>
          <template v-else-if="page === 'codes'">
            <p>Salvează aceste coduri acum. Fiecare poate fi folosit o singură dată. Codurile anterioare nu mai sunt valabile.</p>
            <pre>{{ codes.join('\n') }}</pre>
            <button class="primary" @click="navigate('account')">Am salvat codurile</button>
          </template>
          <form v-else @submit.prevent="submit">
            <label v-if="['forgot','resend','reset'].includes(page)">Email
              <input v-model.trim="email" type="email" autocomplete="username" required />
            </label>
            <label v-if="['change','enable','disable','regenerate'].includes(page)">Parolă curentă
              <input v-model="current" type="password" autocomplete="current-password" required />
            </label>
            <NewPassword v-if="page === 'change' || page === 'reset'" v-model:password="password" v-model:confirmation="confirmation" />
            <template v-if="page === 'confirm'">
              <p>Introdu cheia în aplicația de autentificare (TOTP), apoi confirmă în 10 minute.</p>
              <code>{{ secret }}</code>
            </template>
            <label v-if="['confirm','disable','regenerate'].includes(page)">
              {{ page === 'confirm' ? 'Cod de 6 cifre' : 'Cod 2FA sau cod de recuperare' }}
              <input v-model.trim="code" autocomplete="one-time-code" maxlength="32" required />
            </label>
            <CaptchaField v-if="page === 'forgot' || page === 'resend'" v-model="captcha" :key="retry" />
            <button class="primary" :disabled="password !== confirmation || (['forgot','resend'].includes(page) && !captcha)">
              {{ page === 'forgot' ? 'Trimite linkul' : titles[page] }}
            </button>
          </form>
          <button v-if="page !== start && page !== 'codes'" @click="navigate(start)">Înapoi</button>
        </fieldset>
      </div>
    </div>
  </Teleport>
</template>

<style scoped>
.account-shade { position: fixed; inset: 0; z-index: 100; background: #17171588; display: grid; place-items: center; }
.account { width: min(420px, 94vw); max-height: 94dvh; overflow: auto; overscroll-behavior: contain; padding: 24px; background: white; border-radius: 19px; overflow-wrap: anywhere; outline: none; }
.account-title { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; }
.account-title h2 { margin: 0; letter-spacing: 0; }
.account :deep(form), fieldset { display: grid; grid-template-columns: minmax(0, 1fr); gap: 12px; min-width: 0; }
.account :deep(label) { display: grid; gap: 6px; font-size: 14px; font-weight: 700; }
.account :deep(input:not([type=checkbox])) { width: 100%; padding: 12px; font-size: 16px; font-weight: 500; }
.account :deep(.check) { display: flex; align-items: center; gap: 10px; }
.account :deep(input[type=checkbox]) { accent-color: var(--accent); width: 18px; height: 18px; flex-shrink: 0; }
.account :deep(input:focus-visible) { outline: 2px solid var(--accent); }
.account code, .account pre { background: #f6f6f2; padding: 12px; font-size: 13px; user-select: all; white-space: pre-wrap; }
</style>