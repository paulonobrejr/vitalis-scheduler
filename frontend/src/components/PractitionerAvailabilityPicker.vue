<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import type { Availability } from '../types/api'
import {
  WEEKDAY_LABELS,
  formatWindow,
  groupAvailabilitiesByWeekday,
  isTimeWithinWindows,
  weekdayFromDateInput,
  windowsForWeekday,
} from '../utils/availability'

const props = defineProps<{
  availabilities: Availability[]
  practitionerName?: string | null
}>()

const emit = defineEmits<{
  change: [payload: { scheduledAt: string; valid: boolean }]
}>()

const date = ref('')
const time = ref('')

const weeklyWindows = computed(() => groupAvailabilitiesByWeekday(props.availabilities))
const selectedWeekday = computed(() => weekdayFromDateInput(date.value))
const windowsToday = computed(() =>
  selectedWeekday.value === null ? [] : windowsForWeekday(props.availabilities, selectedWeekday.value),
)

const timeMin = computed(() => windowsToday.value[0]?.starts_at)
const timeMax = computed(() => windowsToday.value[windowsToday.value.length - 1]?.ends_at)

const hasNoAvailabilityToday = computed(() => date.value !== '' && windowsToday.value.length === 0)
const isValid = computed(
  () => date.value !== '' && time.value !== '' && isTimeWithinWindows(time.value, windowsToday.value),
)
const isOutOfWindowGap = computed(
  () => date.value !== '' && time.value !== '' && windowsToday.value.length > 1 && !isValid.value,
)

watch([date, time, () => props.availabilities], () => {
  emit('change', {
    scheduledAt: date.value && time.value ? new Date(`${date.value}T${time.value}`).toISOString() : '',
    valid: isValid.value,
  })
})
</script>

<template>
  <div class="availability-picker">
    <p class="availability-heading">
      Disponibilidade <template v-if="practitionerName">de {{ practitionerName }}</template>
    </p>

    <p v-if="availabilities.length === 0" class="availability-hint">
      Nenhum horário de atendimento cadastrado para este profissional.
    </p>
    <div v-else class="availability-strip">
      <div
        v-for="(windows, weekday) in weeklyWindows"
        :key="weekday"
        class="availability-chip"
        :class="{ 'is-open': windows.length > 0, 'is-selected': weekday === selectedWeekday }"
      >
        <span class="chip-day">{{ WEEKDAY_LABELS[weekday] }}</span>
        <template v-if="windows.length">
          <span v-for="w in windows" :key="w.starts_at" class="chip-window">{{ formatWindow(w) }}</span>
        </template>
        <span v-else class="chip-window chip-empty">—</span>
      </div>
    </div>

    <div class="picker-fields">
      <label class="field">
        Data
        <input v-model="date" type="date" />
      </label>
      <label class="field">
        Horário
        <input v-model="time" type="time" :disabled="hasNoAvailabilityToday" :min="timeMin" :max="timeMax" />
      </label>
    </div>

    <p v-if="hasNoAvailabilityToday" class="availability-hint is-warning">
      Este profissional não atende nesse dia da semana.
    </p>
    <p v-else-if="isOutOfWindowGap" class="availability-hint is-warning">
      Escolha um horário dentro de: {{ windowsToday.map(formatWindow).join(', ') }}.
    </p>
  </div>
</template>

<style scoped>
.availability-picker {
  margin-bottom: 14px;
}

.availability-heading {
  font-size: 13.5px;
  font-weight: 600;
  color: var(--text);
  margin: 0 0 8px;
}

.availability-strip {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  gap: 5px;
  margin-bottom: 12px;
}

.availability-chip {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 2px;
  min-height: 48px;
  padding: 6px 2px;
  border-radius: var(--radius-sm);
  background: var(--bg);
  border: 1px solid var(--border);
}

.availability-chip.is-open {
  background: var(--surface-tint);
}

.availability-chip.is-selected {
  border-color: var(--brand);
  box-shadow: 0 0 0 2px var(--accent-bg);
}

.chip-day {
  font-size: 10px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.02em;
  color: var(--text-muted);
}

.availability-chip.is-open .chip-day {
  color: var(--brand-strong);
}

.chip-window {
  font-size: 9.5px;
  line-height: 1.3;
  color: var(--text);
  text-align: center;
}

.chip-empty {
  color: var(--text-muted);
}

.picker-fields {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}

.picker-fields .field {
  margin-bottom: 0;
}

.availability-hint {
  font-size: 12.5px;
  color: var(--text-muted);
  margin: 8px 0 0;
}

.availability-hint.is-warning {
  color: var(--status-in_progress);
}
</style>
