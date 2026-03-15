import { router } from '@inertiajs/vue3'
import { ref } from 'vue'

export function useSchoolYears(schoolSlug: string) {
    const isProcessing = ref(false)

    function activate(yearId: number) {
        if (!confirm('¿Activar este ciclo como ciclo actual? El ciclo activo anterior se cerrará.')) return
        isProcessing.value = true
        router.patch(
            route('school.school-years.activate', { school: schoolSlug, school_year: yearId }),
            {},
            { onFinish: () => { isProcessing.value = false }, preserveScroll: true }
        )
    }

    function close(yearId: number, yearName: string) {
        if (!confirm(`¿Cerrar el ciclo "${yearName}"? Se bloquearán todas las calificaciones.`)) return
        isProcessing.value = true
        router.patch(
            route('school.school-years.close', { school: schoolSlug, school_year: yearId }),
            {},
            { onFinish: () => { isProcessing.value = false }, preserveScroll: true }
        )
    }

    function cloneYear(yearId: number) {
        isProcessing.value = true
        router.post(
            route('school.school-years.clone', { school: schoolSlug, school_year: yearId }),
            {},
            { onFinish: () => { isProcessing.value = false } }
        )
    }

    function deleteYear(yearId: number) {
        if (!confirm('¿Eliminar este ciclo en borrador? Esta acción no se puede deshacer.')) return
        isProcessing.value = true
        router.delete(
            route('school.school-years.destroy', { school: schoolSlug, school_year: yearId }),
            { onFinish: () => { isProcessing.value = false } }
        )
    }

    return { isProcessing, activate, close, cloneYear, deleteYear }
}
