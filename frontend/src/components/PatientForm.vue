<script setup lang="ts">
import { ref } from 'vue'

defineProps<{ disabled?: boolean }>()

const emit = defineEmits<{
  submit: [payload: { name: string; cpf: string; phone: string; email: string; birth_date: string }]
}>()

const name = ref('')
const cpf = ref('')
const phone = ref('')
const email = ref('')
const birthDate = ref('')
const error = ref('')

function submit() {
  error.value = ''
  const digits = cpf.value.replace(/\D/g, '')

  if (!name.value || digits.length !== 11 || !phone.value || !email.value || !birthDate.value) {
    error.value = 'Preencha todos os campos. O CPF deve ter 11 dígitos.'
    return
  }

  emit('submit', {
    name: name.value,
    cpf: digits,
    phone: phone.value,
    email: email.value,
    birth_date: birthDate.value,
  })
}
</script>

<template>
  <form class="form" @submit.prevent="submit">
    <label class="field">
      Nome
      <input v-model="name" type="text" :disabled="disabled" />
    </label>

    <label class="field">
      CPF
      <input v-model="cpf" type="text" inputmode="numeric" maxlength="14" placeholder="000.000.000-00" :disabled="disabled" />
    </label>

    <label class="field">
      Telefone
      <input v-model="phone" type="text" placeholder="(00) 00000-0000" :disabled="disabled" />
    </label>

    <label class="field">
      E-mail
      <input v-model="email" type="email" :disabled="disabled" />
    </label>

    <label class="field">
      Data de nascimento
      <input v-model="birthDate" type="date" :disabled="disabled" />
    </label>

    <p v-if="error" class="error">{{ error }}</p>

    <button class="btn-primary" type="submit" :disabled="disabled">
      {{ disabled ? 'Salvando…' : '+ Cadastrar paciente' }}
    </button>
  </form>
</template>

<style scoped>
.form {
  display: flex;
  flex-direction: column;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 4px;
  font-size: 13.5px;
  font-weight: 600;
  color: var(--text);
  margin-bottom: 12px;
}

.field input {
  border: 1px solid var(--border);
  border-radius: 8px;
  padding: 8px;
  font-weight: 400;
  background: var(--bg);
  color: var(--text);
}

.error {
  color: var(--danger);
  font-size: 13px;
  margin: 0 0 12px;
}

.btn-primary {
  border-radius: 8px;
  padding: 8px 14px;
  font-weight: 600;
  font-size: 13.5px;
  border: 1px solid var(--accent);
  background: var(--accent);
  color: white;
  align-self: flex-start;
}

.btn-primary:disabled {
  opacity: 0.6;
}
</style>
