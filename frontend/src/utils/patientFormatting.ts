// Mascara o CPF para apresentacao em tela, no mesmo formato que a API ja usa
// para papeis sem acesso ao valor completo (ver PatientResource::maskedCpf
// no backend). Mesmo quando a API envia o CPF completo (recepcao), a lista
// de cadastro nao precisa exibi-lo por extenso na tela - reduz exposicao por
// "shoulder surfing"/compartilhamento de tela sem tirar da recepcao o acesso
// ao dado (que continua chegando completo do backend, se algum fluxo futuro
// precisar dele).
export function maskCpf(cpf: string): string {
  const digits = cpf.replace(/\D/g, '')
  const lastTwo = digits.slice(-2).padStart(2, '*')
  return `***.***.***-${lastTwo}`
}
