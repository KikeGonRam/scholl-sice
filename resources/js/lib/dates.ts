const DATE_ONLY = /^(\d{4})-(\d{2})-(\d{2})(?:T00:00:00(?:\.0+)?Z)?$/

/**
 * Convierte el valor del servidor en fecha local. Las fechas sin hora se arman
 * con el calendario local: `new Date('2026-01-05')` es medianoche en UTC y en
 * México se mostraría como el día 4.
 */
export function parseDate(value: string): Date {
    const parts = DATE_ONLY.exec(value)

    return parts
        ? new Date(Number(parts[1]), Number(parts[2]) - 1, Number(parts[3]))
        : new Date(value)
}

export function formatDate(
    value: string | null | undefined,
    options: Intl.DateTimeFormatOptions = { dateStyle: 'medium' },
): string {
    return value ? parseDate(value).toLocaleDateString('es-MX', options) : '—'
}

/** Fecha local como YYYY-MM-DD, el formato de los campos type="date". */
export function toDateInput(date: Date = new Date()): string {
    const pad = (n: number) => String(n).padStart(2, '0')

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`
}
