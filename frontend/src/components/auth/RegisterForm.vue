<script setup lang="ts">
import { ref, computed } from 'vue';
import { Mail, Lock, User, Eye, EyeOff, AlertCircle, CheckCircle, Loader } from '@lucide/vue';

const emit = defineEmits<{
  success: [user: any];
  switchToLogin: [];
}>();

const form = ref({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
  terms_accepted: false,
  captcha_token: ''
});

const errors = ref<Record<string, string>>({});
const loading = ref(false);
const showPassword = ref(false);
const showPasswordConfirm = ref(false);
const captchaReady = ref(false);

// Password strength
const passwordStrength = computed(() => {
  const pwd = form.value.password;
  if (!pwd) return { score: 0, label: '', color: '' };

  let score = 0;
  if (pwd.length >= 12) score++;
  if (/[a-z]/.test(pwd) && /[A-Z]/.test(pwd)) score++;
  if (/\d/.test(pwd)) score++;
  if (/[^a-zA-Z0-9]/.test(pwd)) score++;

  const labels = ['Foarte slabă', 'Slabă', 'Medie', 'Bună', 'Excelentă'];
  const colors = ['#ef4444', '#f59e0b', '#eab308', '#22c55e', '#10b981'];

  return {
    score,
    label: labels[score],
    color: colors[score]
  };
});

// Validation
const isValidEmail = computed(() => {
  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  return !form.value.email || emailRegex.test(form.value.email);
});

const passwordsMatch = computed(() => {
  return !form.value.password_confirmation ||
         form.value.password === form.value.password_confirmation;
});

async function handleSubmit() {
  errors.value = {};

  // Client-side validation
  if (!form.value.name.trim()) {
    errors.value.name = 'Numele este obligatoriu';
    return;
  }

  if (!isValidEmail.value) {
    errors.value.email = 'Email invalid';
    return;
  }

  if (form.value.password.length < 12) {
    errors.value.password = 'Parola trebuie să aibă minim 12 caractere';
    return;
  }

  if (!passwordsMatch.value) {
    errors.value.password_confirmation = 'Parolele nu coincid';
    return;
  }

  if (!form.value.terms_accepted) {
    errors.value.terms = 'Trebuie să accepți termenii și condițiile';
    return;
  }

  loading.value = true;

  try {
    // Get captcha token
    const captchaToken = await getCaptchaToken();
    form.value.captcha_token = captchaToken;

    const response = await fetch('/api/auth/register', {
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

    emit('success', data.user);
  } catch (error) {
    errors.value.general = 'Conexiunea cu serverul a eșuat';
  } finally {
    loading.value = false;
  }
}

async function getCaptchaToken(): Promise<string> {
  // Implement hCaptcha integration
  return new Promise((resolve) => {
    if (window.hcaptcha) {
      window.hcaptcha.execute({ async: true }).then((response: any) => {
        resolve(response.token);
      });
    } else {
      // Development fallback
      resolve('dev-token');
    }
  });
}
</script>

<template>
  <div class="auth-form">
    <div class="form-header">
      <h2>Creează cont</h2>
      <p>Începe să lansezi muzică profesional</p>
    </div>

    <form @submit.prevent="handleSubmit">
      <!-- General Error -->
      <div v-if="errors.general" class="alert alert-error">
        <AlertCircle :size="20" />
        <span>{{ errors.general }}</span>
      </div>

      <!-- Name -->
      <div class="form-group">
        <label for="name">Nume complet</label>
        <div class="input-wrapper" :class="{ error: errors.name }">
          <User :size="20" class="input-icon" />
          <input
            id="name"
            v-model="form.name"
            type="text"
            placeholder="Maria Vlad"
            :disabled="loading"
            @input="delete errors.name"
          />
        </div>
        <span v-if="errors.name" class="error-text">{{ errors.name }}</span>
      </div>

      <!-- Email -->
      <div class="form-group">
        <label for="email">Adresă email</label>
        <div class="input-wrapper" :class="{ error: errors.email, success: form.email && isValidEmail }">
          <Mail :size="20" class="input-icon" />
          <input
            id="email"
            v-model="form.email"
            type="email"
            placeholder="maria@exemplu.ro"
            :disabled="loading"
            @input="delete errors.email"
          />
          <CheckCircle v-if="form.email && isValidEmail" :size="20" class="input-icon-right success" />
        </div>
        <span v-if="errors.email" class="error-text">{{ errors.email }}</span>
      </div>

      <!-- Password -->
      <div class="form-group">
        <label for="password">Parolă</label>
        <div class="input-wrapper" :class="{ error: errors.password }">
          <Lock :size="20" class="input-icon" />
          <input
            id="password"
            v-model="form.password"
            :type="showPassword ? 'text' : 'password'"
            placeholder="Minim 12 caractere"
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

        <!-- Password Strength -->
        <div v-if="form.password" class="password-strength">
          <div class="strength-bar">
            <div
              class="strength-fill"
              :style="{
                width: `${(passwordStrength.score / 4) * 100}%`,
                backgroundColor: passwordStrength.color
              }"
            ></div>
          </div>
          <span :style="{ color: passwordStrength.color }">
            {{ passwordStrength.label }}
          </span>
        </div>

        <span v-if="errors.password" class="error-text">{{ errors.password }}</span>
        <ul class="password-requirements">
          <li :class="{ met: form.password.length >= 12 }">Minim 12 caractere</li>
          <li :class="{ met: /[a-z]/.test(form.password) && /[A-Z]/.test(form.password) }">
            Litere mari și mici
          </li>
          <li :class="{ met: /\d/.test(form.password) }">Cel puțin o cifră</li>
          <li :class="{ met: /[^a-zA-Z0-9]/.test(form.password) }">
            Cel puțin un simbol special
          </li>
        </ul>
      </div>

      <!-- Password Confirmation -->
      <div class="form-group">
        <label for="password_confirmation">Confirmă parola</label>
        <div class="input-wrapper" :class="{ error: errors.password_confirmation, success: form.password_confirmation && passwordsMatch }">
          <Lock :size="20" class="input-icon" />
          <input
            id="password_confirmation"
            v-model="form.password_confirmation"
            :type="showPasswordConfirm ? 'text' : 'password'"
            placeholder="Repetă parola"
            :disabled="loading"
            @input="delete errors.password_confirmation"
          />
          <button
            type="button"
            class="input-icon-right"
            @click="showPasswordConfirm = !showPasswordConfirm"
            tabindex="-1"
          >
            <Eye v-if="showPasswordConfirm" :size="20" />
            <EyeOff v-else :size="20" />
          </button>
          <CheckCircle v-if="form.password_confirmation && passwordsMatch" :size="20" class="input-icon-right success" />
        </div>
        <span v-if="errors.password_confirmation" class="error-text">{{ errors.password_confirmation }}</span>
      </div>

      <!-- Terms -->
      <div class="form-group">
        <label class="checkbox-label">
          <input
            v-model="form.terms_accepted"
            type="checkbox"
            :disabled="loading"
            @change="delete errors.terms"
          />
          <span>
            Accept <a href="/terms" target="_blank">termenii și condițiile</a> și
            <a href="/privacy" target="_blank">politica de confidențialitate</a>
          </span>
        </label>
        <span v-if="errors.terms" class="error-text">{{ errors.terms }}</span>
      </div>

      <!-- hCaptcha will be rendered here -->
      <div id="hcaptcha-container"></div>

      <!-- Submit Button -->
      <button type="submit" class="btn-primary" :disabled="loading">
        <Loader v-if="loading" :size="20" class="spinning" />
        <span v-else>Creează cont</span>
      </button>
    </form>

    <div class="form-footer">
      <p>
        Ai deja cont?
        <button type="button" @click="emit('switchToLogin')" class="link-button">
          Autentifică-te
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

.input-wrapper.success {
  border-color: #10b981;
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

.input-icon-right.success {
  color: #10b981;
  pointer-events: none;
}

.error-text {
  display: block;
  margin-top: 0.5rem;
  color: #ef4444;
  font-size: 0.875rem;
}

.password-strength {
  margin-top: 0.75rem;
  display: flex;
  align-items: center;
  gap: 1rem;
}

.strength-bar {
  flex: 1;
  height: 4px;
  background: rgba(255, 255, 255, 0.1);
  border-radius: 2px;
  overflow: hidden;
}

.strength-fill {
  height: 100%;
  transition: all 0.3s;
  border-radius: 2px;
}

.password-strength span {
  font-size: 0.875rem;
  font-weight: 600;
}

.password-requirements {
  list-style: none;
  padding: 0;
  margin-top: 0.75rem;
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0.5rem;
  font-size: 0.75rem;
  color: rgba(255, 255, 255, 0.5);
}

.password-requirements li {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.password-requirements li::before {
  content: '○';
  color: rgba(255, 255, 255, 0.3);
}

.password-requirements li.met {
  color: #10b981;
}

.password-requirements li.met::before {
  content: '●';
  color: #10b981;
}

.checkbox-label {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
  cursor: pointer;
  font-size: 0.875rem;
  color: rgba(255, 255, 255, 0.7);
}

.checkbox-label input[type="checkbox"] {
  margin-top: 0.25rem;
  width: 18px;
  height: 18px;
  cursor: pointer;
  accent-color: #fc5024;
}

.checkbox-label a {
  color: #fc5024;
  text-decoration: none;
}

.checkbox-label a:hover {
  text-decoration: underline;
}

.btn-primary {
  width: 100%;
  padding: 1rem;
  background: #fc5024;
  color: white;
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
</style>
