import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '../services/api'
import type { Patient, Practitioner } from '../types/api'

export const useDirectoryStore = defineStore('directory', () => {
  const patients = ref<Patient[]>([])
  const practitioners = ref<Practitioner[]>([])
  const isLoaded = ref(false)

  async function ensureLoaded() {
    if (isLoaded.value) return
    const [patientsRes, practitionersRes] = await Promise.all([
      api.get<{ data: Patient[] } | Patient[]>('/patients'),
      api.get<Practitioner[]>('/practitioners'),
    ])
    const patientsPayload = patientsRes.data
    patients.value = Array.isArray(patientsPayload) ? patientsPayload : patientsPayload.data
    practitioners.value = practitionersRes.data
    isLoaded.value = true
  }

  return { patients, practitioners, isLoaded, ensureLoaded }
})
