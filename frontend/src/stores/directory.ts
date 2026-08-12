import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '../services/api'
import type { Availability, PaginatedResponse, PaginationMeta, Patient, Practitioner } from '../types/api'

/**
 * Pacientes e profissionais sao tratados como um "diretorio" auxiliar,
 * usado tanto para popular selects (ensureLoaded, carregado uma vez) quanto
 * pela tela de cadastro (/cadastros, ver DirectoryView.vue), que lista e
 * cria novos registros.
 */
export const useDirectoryStore = defineStore('directory', () => {
  const patients = ref<Patient[]>([])
  const patientsMeta = ref<PaginationMeta | null>(null)
  const isLoadingPatients = ref(false)

  const practitioners = ref<Practitioner[]>([])
  const isLoaded = ref(false)

  function applyPatientsPage(payload: PaginatedResponse<Patient> | Patient[], append = false) {
    const items = Array.isArray(payload) ? payload : payload.data
    patients.value = append ? [...patients.value, ...items] : items
    patientsMeta.value = Array.isArray(payload) ? null : payload.meta
  }

  async function ensureLoaded() {
    if (isLoaded.value) return
    const [patientsRes, practitionersRes] = await Promise.all([
      api.get<PaginatedResponse<Patient> | Patient[]>('/patients'),
      api.get<Practitioner[]>('/practitioners'),
    ])
    applyPatientsPage(patientsRes.data)
    practitioners.value = practitionersRes.data
    isLoaded.value = true
  }

  async function loadMorePatients() {
    if (!patientsMeta.value || patientsMeta.value.current_page >= patientsMeta.value.last_page) return
    isLoadingPatients.value = true
    try {
      const response = await api.get<PaginatedResponse<Patient>>('/patients', {
        params: { page: patientsMeta.value.current_page + 1 },
      })
      applyPatientsPage(response.data, true)
    } finally {
      isLoadingPatients.value = false
    }
  }

  async function createPatient(payload: {
    name: string
    cpf: string
    phone: string
    email: string
    birth_date: string
  }) {
    const response = await api.post<Patient>('/patients', payload)
    patients.value = [response.data, ...patients.value]
    return response.data
  }

  async function createPractitioner(payload: {
    name: string
    specialty: string
    availabilities?: Availability[]
  }) {
    const response = await api.post<Practitioner>('/practitioners', payload)
    practitioners.value = [response.data, ...practitioners.value]
    return response.data
  }

  return {
    patients,
    patientsMeta,
    isLoadingPatients,
    practitioners,
    isLoaded,
    ensureLoaded,
    loadMorePatients,
    createPatient,
    createPractitioner,
  }
})
