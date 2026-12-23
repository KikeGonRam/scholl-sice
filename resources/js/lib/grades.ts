/** Las calificaciones llegan como texto ("8.50") porque la base usa decimales. */
export function formatScore(score: number | string | null | undefined): string {
    // Sin redondear: un 5.95 mostrado como "6.0" parecería aprobado.
    return score === null || score === undefined || score === ''
        ? '—'
        : Number(score).toFixed(2).replace(/0$/, '')
}

/** Color según el porcentaje de la escala (de 10 o de 100). */
export function scoreColor(score: number | string | null | undefined, maxScore = 10): string {
    if (score === null || score === undefined || score === '') return 'bg-muted'

    const percent = (Number(score) / maxScore) * 100

    if (percent >= 90) return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300'
    if (percent >= 80) return 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300'
    if (percent >= 70) return 'bg-yellow-100 text-yellow-800 dark:bg-yellow-950 dark:text-yellow-300'
    if (percent >= 60) return 'bg-orange-100 text-orange-800 dark:bg-orange-950 dark:text-orange-300'
    return 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300'
}

/** Misma equivalencia que App\Models\GradingConfig::literalFor. */
export function literalGrade(score: number, maxScore = 10): string {
    const percent = (score / maxScore) * 100

    if (percent >= 90) return 'A'
    if (percent >= 80) return 'B'
    if (percent >= 70) return 'C'
    if (percent >= 60) return 'D'
    return 'F'
}
