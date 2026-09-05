<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useDirectoryStore } from '../stores/directory'
import PatientForm from '../components/PatientForm.vue'
import PractitionerForm from '../components/PractitionerForm.vue'
import type { Availability } from '../types/api'
import { maskCpf } from '../utils/patientFormatting'

const directory = useDirectoryStore()
const router = useRouter()

const activeTab = ref<'patients' | 'practitioners'>('patients')
const isSaving = ref(false)
const patientFormKey = ref(0)
const practitionerFormKey = ref(0)

const toast = ref<{ message: string; kind: 'error' | 'success' } | null>(null)
let toastTimer: ReturnType<typeof setTimeout> | undefined

onMounted(() => {
  directory.ensureLoaded()
})

function showToast(message: string, kind: 'error' | 'success') {
  toast.value = { message, kind }
  clearTimeout(toastTimer)
  toastTimer = setTimeout(() => (toast.value = null), 5000)
}

function extractErrorMessage(err: unknown, fallback: string): string {
  const anyErr = err as { response?: { data?: { message?: string; errors?: Record<string, string[]> } } }
  const firstFieldError = Object.values(anyErr.response?.data?.errors ?? {})[0]?.[0]
  return firstFieldError ?? anyErr.response?.data?.message ?? fallback
}

async function handleCreatePatient(payload: {
  name: string
  cpf: string
  phone: string
  email: string
  birth_date: string
}) {
  isSaving.value = true
  try {
    await directory.createPatient(payload)
    showToast('Patient registered successfully.', 'success')
    patientFormKey.value++
  } catch (err) {
    showToast(extractErrorMessage(err, 'Could not register the patient.'), 'error')
  } finally {
    isSaving.value = false
  }
}

async function handleCreatePractitioner(payload: { name: string; specialty: string; availabilities: Availability[] }) {
  isSaving.value = true
  try {
    await directory.createPractitioner(payload)
    showToast('Practitioner registered successfully.', 'success')
    practitionerFormKey.value++
  } catch (err) {
    showToast(extractErrorMessage(err, 'Could not register the practitioner.'), 'error')
  } finally {
    isSaving.value = false
  }
}

async function loadMorePatients() {
  try {
    await directory.loadMorePatients()
  } catch {
    showToast('Could not load more patients.', 'error')
  }
}
</script>

<template>
  <div class="page">
    <header class="topbar">
      <div>
        <h1>Directory</h1>
        <p class="user-info">Patients and practitioners</p>
      </div>
      <div class="topbar-actions">
        <button class="btn-secondary" @click="router.push({ name: 'board' })">Back to schedule</button>
      </div>
    </header>

    <nav class="tabs">
      <button :class="{ active: activeTab === 'patients' }" @click="activeTab = 'patients'">Patients</button>
      <button :class="{ active: activeTab === 'practitioners' }" @click="activeTab = 'practitioners'">
        Practitioners
      </button>
    </nav>

    <main class="content">
      <div v-if="activeTab === 'patients'" class="directory-grid">
        <section class="panel">
          <h2>New patient</h2>
          <PatientForm :key="patientFormKey" :disabled="isSaving" @submit="handleCreatePatient" />
        </section>

        <section class="panel">
          <h2>Registered patients</h2>
          <p v-if="!directory.patients.length" class="empty-state">No patients registered yet.</p>
          <ul class="entity-list">
            <li v-for="patient in directory.patients" :key="patient.id">
              <strong>{{ patient.name }}</strong>
              <span>{{ maskCpf(patient.cpf) }} · {{ patient.phone }} · {{ patient.email }}</span>
            </li>
          </ul>
          <button
            v-if="directory.patientsMeta && directory.patientsMeta.current_page < directory.patientsMeta.last_page"
            class="btn-secondary load-more"
            :disabled="directory.isLoadingPatients"
            @click="loadMorePatients"
          >
            {{ directory.isLoadingPatients ? 'Loading…' : 'Load more' }}
          </button>
        </section>
      </div>

      <div v-else class="directory-grid">
        <section class="panel">
          <h2>New practitioner</h2>
          <PractitionerForm :key="practitionerFormKey" :disabled="isSaving" @submit="handleCreatePractitioner" />
        </section>

        <section class="panel">
          <h2>Registered practitioners</h2>
          <p v-if="!directory.practitioners.length" class="empty-state">No practitioners registered yet.</p>
          <ul class="entity-list">
            <li v-for="practitioner in directory.practitioners" :key="practitioner.id">
              <strong>{{ practitioner.name }}</strong>
              <span>{{ practitioner.specialty }}</span>
            </li>
          </ul>
        </section>
      </div>
    </main>

    <div v-if="toast" class="toast" :class="toast.kind">{{ toast.message }}</div>
  </div>
</template>

<style scoped>
.page {
  display: flex;
  flex-direction: column;
  min-height: 100svh;
}

.topbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
  padding: 16px 24px;
  background: var(--surface);
  border-bottom: 1px solid var(--border);
}

.topbar h1 {
  font-size: 18px;
}

.user-info {
  margin: 2px 0 0;
  font-size: 12.5px;
  color: var(--text-muted);
}

.btn-secondary {
  border-radius: 8px;
  padding: 8px 14px;
  font-weight: 600;
  font-size: 13.5px;
  border: 1px solid var(--border);
  background: var(--bg);
  color: var(--text);
}

.tabs {
  display: flex;
  gap: 4px;
  padding: 12px 24px 0;
}

.tabs button {
  border: none;
  background: transparent;
  padding: 8px 14px;
  font-weight: 600;
  font-size: 13.5px;
  color: var(--text-muted);
  border-bottom: 2px solid transparent;
}

.tabs button.active {
  color: var(--accent);
  border-color: var(--accent);
}

.content {
  flex: 1;
  padding: 16px 24px 32px;
}

.directory-grid {
  display: grid;
  grid-template-columns: minmax(280px, 380px) 1fr;
  gap: 16px;
  align-items: start;
}

@media (max-width: 800px) {
  .directory-grid {
    grid-template-columns: 1fr;
  }
}

.panel {
  background: color-mix(in srgb, var(--surface) 60%, transparent);
  border-radius: 12px;
  padding: 16px;
}

.panel h2 {
  font-size: 14px;
  margin: 0 0 12px;
}

.entity-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
  list-style: none;
  padding: 0;
  margin: 0 0 12px;
}

.entity-list li {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 8px 10px;
  border-radius: 8px;
  background: var(--surface);
  font-size: 13px;
}

.entity-list span {
  color: var(--text-muted);
  font-size: 12px;
}

.empty-state {
  color: var(--text-muted);
  font-size: 13px;
  padding: 8px 0 16px;
}

.load-more {
  align-self: center;
}

.toast {
  position: fixed;
  bottom: 20px;
  left: 50%;
  transform: translateX(-50%);
  padding: 10px 18px;
  border-radius: 8px;
  font-size: 13.5px;
  font-weight: 600;
  color: white;
  box-shadow: var(--shadow);
  z-index: 100;
}

.toast.error {
  background: var(--danger);
}

.toast.success {
  background: var(--status-completed);
}
</style>
