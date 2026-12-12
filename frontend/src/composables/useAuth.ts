import { ref, computed } from 'vue';
import { apiClient, type User } from '../api/apiClient';

const user = ref<User | null>(null);
const loading = ref(false);
const initialized = ref(false);

export function useAuth() {
  const isAuthenticated = computed(() => !!user.value);

  async function checkAuth(): Promise<boolean> {
    if (initialized.value) return isAuthenticated.value;

    loading.value = true;
    try {
      const response = await apiClient.me();
      user.value = response.user;
      initialized.value = true;
      return true;
    } catch (error) {
      user.value = null;
      initialized.value = true;
      return false;
    } finally {
      loading.value = false;
    }
  }

  async function login(email: string, password: string, captchaToken: string, remember = false) {
    loading.value = true;
    try {
      const response = await apiClient.login({
        email,
        password,
        captcha_token: captchaToken,
        remember,
      });

      if ('requires_2fa' in response) {
        return response;
      }

      user.value = response.user;
      return response;
    } finally {
      loading.value = false;
    }
  }

  async function register(data: {
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
    terms_accepted: boolean;
    captcha_token: string;
  }) {
    loading.value = true;
    try {
      const response = await apiClient.register(data);
      return response;
    } finally {
      loading.value = false;
    }
  }

  async function logout() {
    loading.value = true;
    try {
      await apiClient.logout();
      user.value = null;
      initialized.value = false;
    } finally {
      loading.value = false;
    }
  }

  return {
    user,
    loading,
    isAuthenticated,
    checkAuth,
    login,
    register,
    logout,
  };
}
