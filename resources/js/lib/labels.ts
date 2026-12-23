import type { App } from 'vue'
import { formatDate } from './dates'

/** Texto en pantalla de los valores que la base guarda en inglés. */
const LABELS: Record<string, string> = {
    // Estados
    active: 'Activo', inactive: 'Inactivo', withdrawn: 'Baja', draft: 'Borrador',
    closed: 'Cerrado', pending: 'Pendiente', partial: 'Parcial', paid: 'Pagado',
    overdue: 'Vencido', cancelled: 'Cancelado',
    // Asistencia
    present: 'Presente', absent: 'Falta', late: 'Retardo', justified: 'Justificada',
    // Turnos
    morning: 'Matutino', afternoon: 'Vespertino', evening: 'Nocturno',
    // Comunicados
    general: 'General', academic: 'Académico', administrative: 'Administrativo',
    event: 'Evento', urgent: 'Urgente',
    // Cobranza
    monthly: 'Mensual', per_period: 'Por periodo', one_time: 'Pago único', annual: 'Anual',
    cash: 'Efectivo', transfer: 'Transferencia', card: 'Tarjeta', check: 'Cheque', other: 'Otro',
    // Roles
    'super-admin': 'Super-administrador', 'school-admin': 'Dirección', coordinator: 'Coordinación',
    secretary: 'Secretaría', cashier: 'Caja', teacher: 'Docente', prefect: 'Prefectura',
    counselor: 'Orientación', student: 'Alumno', guardian: 'Tutor', parent: 'Tutor',
    // Planes de la plataforma
    basic: 'Básico', professional: 'Profesional', enterprise: 'Empresarial',
}

/** Un valor sin traducción ya viene en español: solo se le pone mayúscula. */
export function label(value: string | null | undefined): string {
    if (!value) return '—'

    return LABELS[value] ?? value.charAt(0).toUpperCase() + value.slice(1)
}

const MXN = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' })

/** Los importes llegan como texto ("1800.00") porque la base usa decimales. */
export function money(value: number | string | null | undefined): string {
    return MXN.format(Number(value ?? 0))
}

export const LabelPlugin = {
    install(app: App): void {
        app.config.globalProperties.$label = label
        app.config.globalProperties.$money = money
        app.config.globalProperties.$date = formatDate
    },
}

declare module 'vue' {
    interface ComponentCustomProperties {
        $label: typeof label
        $money: typeof money
        $date: typeof formatDate
    }
}
