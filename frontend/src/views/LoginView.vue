<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()
const router = useRouter()

const email = ref('recepcao@vitalis.example')
const password = ref('password')
const error = ref('')
const isSubmitting = ref(false)

async function submit() {
  error.value = ''
  isSubmitting.value = true
  try {
    await auth.login(email.value, password.value)
    router.push({ name: 'board' })
  } catch {
    error.value = 'E-mail ou senha inválidos. Verifique os dados e tente novamente.'
  } finally {
    isSubmitting.value = false
  }
}
</script>

<template>
  <div class="login-page">
    <form class="login-card" @submit.prevent="submit">
      <div class="brand">
        <svg class="brand-icon" viewBox="0 0 32 32" fill="none" aria-hidden="true">
          <rect width="32" height="32" rx="9" fill="var(--brand)" />
          <path
            d="M9 17.5h2.6l1.8-3.4 2.6 6.4 1.9-4.5h1.6"
            stroke="#fff"
            stroke-width="1.8"
            stroke-linecap="round"
            stroke-linejoin="round"
            fill="none"
          />
          <path
            d="M16 22c-3.6-2.3-6.4-4.6-6.4-7.6a3.4 3.4 0 0 1 6.4-1.7 3.4 3.4 0 0 1 6.4 1.7c0 3-2.8 5.3-6.4 7.6Z"
            stroke="#fff"
            stroke-width="1.6"
            stroke-linejoin="round"
            fill="none"
          />
        </svg>
        <span class="brand-name">Vitalis</span>
      </div>

      <h1>Bem-vindo de volta</h1>
      <p class="subtitle">Entre para gerenciar a agenda de consultas</p>

      <label class="field">
        E-mail
        <input v-model="email" type="email" required autocomplete="username" />
      </label>

      <label class="field">
        Senha
        <input v-model="password" type="password" required autocomplete="current-password" />
      </label>

      <p v-if="error" class="error">{{ error }}</p>

      <button class="btn btn-primary submit-btn" type="submit" :disabled="isSubmitting">
        {{ isSubmitting ? 'Entrando…' : 'Entrar' }}
      </button>

      <div class="demo-hint">
        <strong>Contas de demonstração</strong>
        <span>recepcao@vitalis.example</span>
        <span>profissional@vitalis.example</span>
        <span class="demo-password">senha: password</span>
      </div>
    </form>
  </div>
</template>

<style scoped>
.login-page {
  min-height: 100svh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 16px;
  background:
    radial-gradient(60% 50% at 50% -10%, color-mix(in srgb, var(--brand) 22%, transparent), transparent 70%),
    var(--bg);
}

.login-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  padding: 36px;
  width: 100%;
  max-width: 400px;
  box-shadow: var(--shadow);
}

.brand {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 24px;
}

.brand-icon {
  width: 30px;
  height: 30px;
}

.brand-name {
  font-size: 17px;
  font-weight: 800;
  color: var(--ink);
  letter-spacing: -0.01em;
}

h1 {
  font-size: 23px;
  margin-bottom: 4px;
}

.subtitle {
  color: var(--text-muted);
  font-size: 13.5px;
  margin: 0 0 26px;
}

.submit-btn {
  width: 100%;
  padding: 12px;
  font-size: 14px;
  margin-top: 4px;
}

.demo-hint {
  margin-top: 20px;
  padding: 12px 14px;
  border-radius: var(--radius-sm);
  background: var(--surface-tint);
  display: flex;
  flex-direction: column;
  gap: 3px;
  font-size: 12px;
  line-height: 1.6;
  color: var(--text-muted);
}

.demo-hint strong {
  color: var(--text-h);
  font-size: 12.5px;
  margin-bottom: 2px;
}

.demo-password {
  color: var(--brand);
  font-weight: 600;
}
</style>
