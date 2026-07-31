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
      <h1>Vitalis Scheduler</h1>
      <p class="subtitle">Agendamento de consultas</p>

      <label class="field">
        E-mail
        <input v-model="email" type="email" required autocomplete="username" />
      </label>

      <label class="field">
        Senha
        <input v-model="password" type="password" required autocomplete="current-password" />
      </label>

      <p v-if="error" class="error">{{ error }}</p>

      <button class="btn-primary" type="submit" :disabled="isSubmitting">
        {{ isSubmitting ? 'Entrando…' : 'Entrar' }}
      </button>

      <p class="demo-hint">
        Contas de demonstração:<br />
        recepcao@vitalis.example · profissional@vitalis.example<br />
        senha: password
      </p>
    </form>
  </div>
</template>

<style scoped>
.login-page {
  min-height: 100svh;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--bg);
  padding: 16px;
}

.login-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 14px;
  padding: 32px;
  width: 100%;
  max-width: 380px;
  box-shadow: var(--shadow);
}

h1 {
  font-size: 22px;
  margin-bottom: 2px;
}

.subtitle {
  color: var(--text-muted);
  font-size: 13.5px;
  margin: 0 0 24px;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 4px;
  font-size: 13.5px;
  font-weight: 600;
  margin-bottom: 14px;
}

.field input {
  border: 1px solid var(--border);
  border-radius: 8px;
  padding: 9px 10px;
  font-weight: 400;
  background: var(--bg);
  color: var(--text);
}

.error {
  color: var(--danger);
  font-size: 13px;
  margin: 0 0 14px;
}

.btn-primary {
  width: 100%;
  background: var(--accent);
  color: white;
  border: none;
  border-radius: 8px;
  padding: 10px;
  font-weight: 600;
  font-size: 14px;
}

.btn-primary:disabled {
  opacity: 0.6;
}

.demo-hint {
  margin-top: 18px;
  font-size: 12px;
  line-height: 1.5;
  color: var(--text-muted);
  text-align: center;
}
</style>
