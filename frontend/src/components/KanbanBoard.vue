<script setup lang="ts">
import { reactive, watch } from 'vue'
import draggable from 'vuedraggable'
import type { Appointment, AppointmentStatusValue } from '../types/api'
import AppointmentCard from './AppointmentCard.vue'

const props = defineProps<{
  appointments: Appointment[]
}>()

const emit = defineEmits<{
  transition: [appointment: Appointment, status: AppointmentStatusValue]
}>()

const ACTIVE_COLUMNS: { status: 'scheduled' | 'confirmed' | 'in_progress'; label: string }[] = [
  { status: 'scheduled', label: 'Agendada' },
  { status: 'confirmed', label: 'Confirmada' },
  { status: 'in_progress', label: 'Em Atendimento' },
]

const columnCards = reactive<Record<'scheduled' | 'confirmed' | 'in_progress', Appointment[]>>({
  scheduled: [],
  confirmed: [],
  in_progress: [],
})

function syncColumns() {
  for (const column of ACTIVE_COLUMNS) {
    columnCards[column.status] = props.appointments
      .filter((a) => a.status === column.status)
      .sort((a, b) => a.scheduled_at.localeCompare(b.scheduled_at))
  }
}

watch(() => props.appointments, syncColumns, { immediate: true, deep: true })

function canDrop(evt: { draggedContext?: { element?: Appointment } }, targetStatus: AppointmentStatusValue) {
  const element = evt.draggedContext?.element
  if (!element) return true
  return element.available_transitions.some((t) => t.value === targetStatus)
}

function onColumnDrop(evt: { added?: { element: Appointment } }, targetStatus: AppointmentStatusValue) {
  if (!evt.added) return
  emit('transition', evt.added.element, targetStatus)
}

function onDragStart() {
  document.body.classList.add('dragging')
}

function onDragEnd() {
  document.body.classList.remove('dragging')
}
</script>

<template>
  <div class="board">
    <section v-for="column in ACTIVE_COLUMNS" :key="column.status" class="column">
      <h2 class="column-title">
        {{ column.label }}
        <span class="count">{{ columnCards[column.status].length }}</span>
      </h2>
      <p v-if="!columnCards[column.status].length" class="empty-column">Nenhuma consulta</p>
      <draggable
        v-model="columnCards[column.status]"
        item-key="id"
        tag="div"
        class="column-body"
        group="board-columns"
        :sort="false"
        :force-fallback="true"
        ghost-class="card-ghost"
        :move="(evt: any) => canDrop(evt, column.status)"
        @change="(evt: any) => onColumnDrop(evt, column.status)"
        @start="onDragStart"
        @end="onDragEnd"
      >
        <template #item="{ element }">
          <AppointmentCard :appointment="element" @transition="(status) => emit('transition', element, status)" />
        </template>
      </draggable>
    </section>
  </div>
</template>

<style scoped>
.board {
  display: grid;
  grid-template-columns: repeat(3, minmax(260px, 1fr));
  gap: 16px;
  min-width: 800px;
}

@media (max-width: 900px) {
  .board {
    grid-template-columns: 1fr;
    min-width: 0;
  }
}

.column {
  background: color-mix(in srgb, var(--surface) 60%, transparent);
  border-radius: var(--radius-md);
  padding: 10px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  min-height: 200px;
}

.column-title {
  font-size: 13.5px;
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 0 4px;
}

.count {
  font-size: 11.5px;
  color: var(--text-muted);
  background: var(--bg);
  border-radius: var(--radius-pill);
  padding: 1px 7px;
}

.column-body {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.empty-column {
  color: var(--text-muted);
  font-size: 13px;
  text-align: center;
  padding: 24px 8px;
}
</style>
