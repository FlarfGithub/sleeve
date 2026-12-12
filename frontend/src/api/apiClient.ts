export interface User {
  id: number;
  name: string;
  email: string;
  email_verified: boolean;
  two_factor_enabled: boolean;
  locale: string;
  timezone: string;
  last_login_at: string | null;
}

export interface LoginCredentials {
  email: string;
  password: string;
  captcha_token: string;
  remember?: boolean;
}

export interface RegisterData {
  name: string;
  email: string;
  password: string;
  password_confirmation: string;
  terms_accepted: boolean;
  captcha_token: string;
}

export interface ApiError {
  message: string;
  errors?: Record<string, string[]>;
}

class ApiClient {
  private baseUrl = '/api';
  private token: string | null = null;

  constructor() {
    // Load token from localStorage on init
    this.token = localStorage.getItem('auth_token');
  }

  setToken(token: string) {
    this.token = token;
    localStorage.setItem('auth_token', token);
  }

  clearToken() {
    this.token = null;
    localStorage.removeItem('auth_token');
  }

  private async request<T>(endpoint: string, options?: RequestInit): Promise<T> {
    const headers: HeadersInit = {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      ...(this.token && { 'Authorization': `Bearer ${this.token}` }),
      ...options?.headers,
    };

    const response = await fetch(`${this.baseUrl}${endpoint}`, {
      ...options,
      headers,
    });

    // Handle 401 Unauthorized
    if (response.status === 401) {
      this.clearToken();
      window.location.href = '/login';
      throw new Error('Unauthorized');
    }

    const data = await response.json();

    if (!response.ok) {
      const error: ApiError = {
        message: data.message || 'An error occurred',
        errors: data.errors,
      };
      throw error;
    }

    return data;
  }

  // Auth methods
  async register(data: RegisterData): Promise<{ user: User; message: string }> {
    return this.request('/auth/register', {
      method: 'POST',
      body: JSON.stringify(data),
    });
  }

  async login(data: LoginCredentials): Promise<{ user: User; token: string; message: string } | { requires_2fa: true; temp_token: string }> {
    const response = await this.request<any>('/auth/login', {
      method: 'POST',
      body: JSON.stringify(data),
    });

    if (response.token) {
      this.setToken(response.token);
    }

    return response;
  }

  async verify2FA(tempToken: string, code: string): Promise<{ user: User; token: string; message: string }> {
    const response = await this.request<{ user: User; token: string; message: string }>('/auth/verify-2fa', {
      method: 'POST',
      body: JSON.stringify({ temp_token: tempToken, code }),
    });

    if (response.token) {
      this.setToken(response.token);
    }

    return response;
  }

  async verifyEmail(token: string): Promise<{ user: User; message: string }> {
    return this.request('/auth/verify-email', {
      method: 'POST',
      body: JSON.stringify({ token }),
    });
  }

  async resendVerification(email: string): Promise<{ message: string }> {
    return this.request('/auth/resend-verification', {
      method: 'POST',
      body: JSON.stringify({ email }),
    });
  }

  async forgotPassword(email: string, captchaToken: string): Promise<{ message: string }> {
    return this.request('/auth/forgot-password', {
      method: 'POST',
      body: JSON.stringify({ email, captcha_token: captchaToken }),
    });
  }

  async resetPassword(token: string, email: string, password: string, passwordConfirmation: string): Promise<{ message: string }> {
    return this.request('/auth/reset-password', {
      method: 'POST',
      body: JSON.stringify({
        token,
        email,
        password,
        password_confirmation: passwordConfirmation,
      }),
    });
  }

  async me(): Promise<{ user: User }> {
    return this.request('/auth/me');
  }

  async logout(): Promise<{ message: string }> {
    await this.request('/auth/logout', { method: 'POST' });
    this.clearToken();
    return { message: 'Logged out successfully' };
  }

  async changePassword(currentPassword: string, password: string, passwordConfirmation: string): Promise<{ message: string }> {
    return this.request('/auth/change-password', {
      method: 'POST',
      body: JSON.stringify({
        current_password: currentPassword,
        password,
        password_confirmation: passwordConfirmation,
      }),
    });
  }

  // 2FA methods
  async enable2FA(): Promise<{ secret: string; qr_code_url: string; message: string }> {
    return this.request('/auth/2fa/enable', { method: 'POST' });
  }

  async confirm2FA(code: string): Promise<{ recovery_codes: string[]; message: string }> {
    return this.request('/auth/2fa/confirm', {
      method: 'POST',
      body: JSON.stringify({ code }),
    });
  }

  async disable2FA(password: string): Promise<{ message: string }> {
    return this.request('/auth/2fa/disable', {
      method: 'POST',
      body: JSON.stringify({ password }),
    });
  }

  async getRecoveryCodes(): Promise<{ recovery_codes: string[]; message: string }> {
    return this.request('/auth/2fa/recovery-codes');
  }

  async regenerateRecoveryCodes(password: string): Promise<{ recovery_codes: string[]; message: string }> {
    return this.request('/auth/2fa/recovery-codes/regenerate', {
      method: 'POST',
      body: JSON.stringify({ password }),
    });
  }
}

export const apiClient = new ApiClient();
