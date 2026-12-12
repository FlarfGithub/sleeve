<script setup lang="ts">
import { ref } from 'vue';
import { Mail, Lock, Eye, EyeOff, AlertCircle, Loader } from '@lucide/vue';

const emit = defineEmits<{
  success: [data: any];
  switchToRegister: [];
  forgotPassword: [];
}>();

const form = ref({
  email: '',
  password: '',
  remember: false,
  captcha_token: ''
});

const errors = ref<Record<string, string>>({});
const loading = ref(false);
const showPassword = ref(false);
const requires2FA = ref(false);
const tempToken = ref('');
const twoFactorCode = ref('');

async function handleSubmit() {
  errors.value = {};

  if (!form.value.email.trim()) {
    errors.value.email = 'Emailul este obligatoriu';
    return;
  }

  if (!form.value.password) {
    errors.value.password = 'Parola este obligatorie';
    return;
  }

  loading.value = true;

  try {
    const captchaToken = await getCaptchaToken();
    form.value.captcha_token = captchaToken;

    const response = await fetch('/api/auth/login', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      },
      body: JSON.stringify(form.value)
    });

    const data = await response.json();

    if (!response.ok) {
      if (data.errors) {
        errors.value = data.errors;
      } else {
        errors.value.general = data.message || 'A apărut o eroare';
      }
      return;
    }

    if (data.requires_2fa) {
      requires2FA.value = true;
      tempToken.value = data.temp_token;
      return;
    }

    emit('success', data);
  } catch (error) {
    errors.value.general = 'Conexiunea cu serverul a eșuat';
  } finally {
    loading.value = false;
  }
}

async function verify2FA() {
  errors.value = {};

  if (!twoFactorCode.value || twoFactorCode.value.length !== 6) {
    errors.value.code = 'Codul trebuie să aibă 6 cifre';
    return;
  }

  loading.value = true;

  try {
    const response = await fetch('/api/auth/verify-2fa', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      },
      body: JSON.stringify({
        temp_token: tempToken.value,
        code: twoFactorCode.value
      })
    });

    const data = await response.json();

    if (!response.ok) {
      errors.value.general = data.message || 'Cod 2FA incorect';
      return;
    }

    emit('success', data);
  } catch (error) {
    errors.value.general = 'Conexiunea cu serverul a eșuat';
  } finally {
    loading.value = false;
  }
}

async function getCaptchaToken(): Promise<string> {
  return new Promise((resolve) => {
    if (window.hcaptcha) {
      window.hcaptcha.execute({ async: true }).then((response: any) => {
        resolve(response.token);
      });
    } else {
      resolve('dev-token');
    }
  });
}
</script>

<template>
  <div class="auth-form">
    <!-- Regular Login -->
    <div v-if="!requires2FA">
      <div class="form-header">
        <h2>Bun venit înapoi</h2>
        <p>Autentifică-te pentru a continua</p>
      </div>

      <form @submit.prevent="handleSubmit">
        <div v-if="errors.general" class="alert alert-error">
          <AlertCircle :size="20" />
          <span>{{ errors.general }}</span>
        </div>

        <!-- Email -->
        <div class="form-group">
          <label for="email">Adresă email</label>
          <div class="input-wrapper" :class="{ error: errors.email }">
            <Mail :size="20" class="input-icon" />
            <input
              id="email"
              v-model="form.email"
              type="email"
              placeholder="maria@exemplu.ro"
              :disabled="loading"
              @input="delete errors.email"
            />
          </div>
          <span v-if="errors.email" class="error-text">{{ errors.email }}</span>
        </div>

        <!-- Password -->
        <div class="form-group">
          <div class="label-row">
            <label for="password">Parolă</label>
            <button type="button" @click="emit('forgotPassword')" class="link-button small">
              Ai uitat parola?
            </button>
          </div>
          <div class="input-wrapper" :class="{ error: errors.password }">
            <Lock :size="20" class="input-icon" />
            <input
              id="password"
              v-model="form.password"
              :type="showPassword ? 'text' : 'password'"
              placeholder="Parola ta"
              :disabled="loading"
              @input="delete errors.password"
            />
            <button
              type="button"
              class="input-icon-right"
              @click="showPassword = !showPassword"
              tabindex="-1"
            >
              <Eye v-if="showPassword" :size="20" />
              <EyeOff v-else :size="20" />
            </button>
          </div>
          <span v-if="errors.password" class="error-text">{{ errors.password }}</span>
        </div>

        <!-- Remember Me -->
        <div class="form-group">
          <label class="checkbox-label">
            <input
              v-model="form.remember"
              type="checkbox"
              :disabled="loading"
            />
            <span>Ține-mă minte</span>
          </label>
        </div>

        <button type="submit" class="btn-primary" :disabled="loading">
          <Loader v-if="loading" :size="20" class="spinning" />
          <span v-else>Autentificare</span>
        </button>
      </form>
    </div>

    <!-- 2FA Verification -->
    <div v-else>
      <div class="form-header">
        <h2>Verificare în doi pași</h2>
        <p>Introdu codul din aplicația de autentificare</p>
      </div>

      <form @submit.prevent="verify2FA">
        <div v-if="errors.general" class="alert alert-error">
          <AlertCircle :size="20" />
          <span>{{ errors.general }}</span>
        </div>

        <div class="form-group">
          <label for="code">Cod 2FA</label>
          <input
            id="code"
            v-model="twoFactorCode"
            type="text"
            inputmode="numeric"
            pattern="[0-9]*"
            maxlength="6"
            placeholder="123456"
            class="code-input"
            :disabled="loading"
            @input="delete errors.code"
          />
          <span v-if="errors.code" class="error-text">{{ errors.code }}</span>
        </div>

        <button type="submit" class="btn-primary" :disabled="loading || twoFactorCode.length !== 6">
          <Loader v-if="loading" :size="20" class="spinning" />
          <span v-else>Verifică codul</span>
        </button>

        <button
          type="button"
          @click="requires2FA = false; twoFactorCode = ''"
          class="btn-secondary"
          :disabled="loading"
        >
          Înapoi
        </button>
      </form>
    </div>

    <div class="form-footer">
      <p>
        Nu ai cont?
        <button type="button" @click="emit('switchToRegister')" class="link-button">
          Înregistrează-te
        </button>
      </p>
    </div>
  </div>
</template>

<style scoped>
.auth-form {
  max-width: 480px;
  margin: 0 auto;
  padding: 2rem;
}

.form-header {
  text-align: center;
  margin-bottom: 2rem;
}

.form-header h2 {
  font-size: 2rem;
  font-weight: 700;
  margin-bottom: 0.5rem;
  color: #fff;
}

.form-header p {
  color: rgba(255, 255, 255, 0.6);
  font-size: 1rem;
}

.alert {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 1rem;
  border-radius: 12px;
  margin-bottom: 1.5rem;
  font-size: 0.875rem;
}

.alert-error {
  background: rgba(239, 68, 68, 0.1);
  border: 1px solid rgba(239, 68, 68, 0.3);
  color: #ef4444;
}

.form-group {
  margin-bottom: 1.5rem;
}

.form-group label {
  display: block;
  margin-bottom: 0.5rem;
  font-weight: 600;
  color: rgba(255, 255, 255, 0.9);
  font-size: 0.875rem;
}

.label-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 0.5rem;
}

.input-wrapper {
  position: relative;
  display: flex;
  align-items: center;
  background: rgba(255, 255, 255, 0.05);
  border: 2px solid rgba(255, 255, 255, 0.1);
  border-radius: 12px;
  transition: all 0.2s;
}

.input-wrapper:focus-within {
  border-color: #fc5024;
  background: rgba(255, 255, 255, 0.08);
}

.input-wrapper.error {
  border-color: #ef4444;
  background: rgba(239, 68, 68, 0.05);
}

.input-wrapper input {
  flex: 1;
  padding: 1rem 1rem 1rem 3rem;
  background: transparent;
  border: none;
  color: #fff;
  font-size: 1rem;
  outline: none;
}

.input-wrapper input::placeholder {
  color: rgba(255, 255, 255, 0.4);
}

.input-wrapper input:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.input-icon {
  position: absolute;
  left: 1rem;
  color: rgba(255, 255, 255, 0.4);
  pointer-events: none;
}

.input-icon-right {
  position: absolute;
  right: 1rem;
  color: rgba(255, 255, 255, 0.4);
  background: none;
  border: none;
  cursor: pointer;
  padding: 0;
  display: flex;
  align-items: center;
}

.error-text {
  display: block;
  margin-top: 0.5rem;
  color: #ef4444;
  font-size: 0.875rem;
}

.checkbox-label {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  cursor: pointer;
  font-size: 0.875rem;
  color: rgba(255, 255, 255, 0.7);
}

.checkbox-label input[type="checkbox"] {
  width: 18px;
  height: 18px;
  cursor: pointer;
  accent-color: #fc5024;
}

.code-input {
  width: 100%;
  padding: 1.25rem;
  background: rgba(255, 255, 255, 0.05);
  border: 2px solid rgba(255, 255, 255, 0.1);
  border-radius: 12px;
  color: #fff;
  font-size: 2rem;
  font-weight: 700;
  text-align: center;
  letter-spacing: 0.5em;
  outline: none;
  transition: all 0.2s;
}

.code-input:focus {
  border-color: #fc5024;
  background: rgba(255, 255, 255, 0.08);
}

.btn-primary, .btn-secondary {
  width: 100%;
  padding: 1rem;
  border: none;
  border-radius: 12px;
  font-size: 1rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
}

.btn-primary {
  background: #fc5024;
  color: white;
  margin-top: 2rem;
}

.btn-primary:hover:not(:disabled) {
  background: #e04420;
  transform: translateY(-1px);
  box-shadow: 0 8px 24px rgba(252, 80, 36, 0.4);
}

.btn-primary:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.btn-secondary {
  background: rgba(255, 255, 255, 0.05);
  color: rgba(255, 255, 255, 0.9);
  margin-top: 1rem;
  border: 1px solid rgba(255, 255, 255, 0.1);
}

.btn-secondary:hover:not(:disabled) {
  background: rgba(255, 255, 255, 0.1);
}

.spinning {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}

.form-footer {
  text-align: center;
  margin-top: 2rem;
  padding-top: 2rem;
  border-top: 1px solid rgba(255, 255, 255, 0.1);
  color: rgba(255, 255, 255, 0.6);
}

.link-button {
  background: none;
  border: none;
  color: #fc5024;
  font-weight: 600;
  cursor: pointer;
  padding: 0;
  font-size: inherit;
}

.link-button:hover {
  text-decoration: underline;
}

.link-button.small {
  font-size: 0.875rem;
}
</style>
