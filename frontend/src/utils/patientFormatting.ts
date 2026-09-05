// Masks the CPF for on-screen display, in the same format the API already
// uses for roles without access to the full value (see
// PatientResource::maskedCpf in the backend). Even when the API sends the
// full CPF (reception), the directory list doesn't need to display it in
// full on screen - reduces exposure to shoulder surfing/screen sharing
// without taking access to the data away from reception (which still
// arrives in full from the backend, should some future flow need it).
export function maskCpf(cpf: string): string {
  const digits = cpf.replace(/\D/g, '')
  const lastTwo = digits.slice(-2).padStart(2, '*')
  return `***.***.***-${lastTwo}`
}
