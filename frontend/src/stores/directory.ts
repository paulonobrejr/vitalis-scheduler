import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '../services/api'
import type { Patient, Practitioner } from '../types/api'

/**
 * Pacientes e profissionais sao tratados como um "diretorio" auxiliar,
 * carregado uma vez para popular selects - o foco do desafio e o ciclo de
 * vida da consulta, entao esse cadastro fica propositalmente simples.
 */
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
