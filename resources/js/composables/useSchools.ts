import { router } from '@inertiajs/vue3'
import { ref } from 'vue'

export function useSchools() {
    const isDeleting = ref(false)
    const isToggling = ref(false)

    function deleteSchool(schoolId: number, schoolName: string) {
        if (!confirm(`¿Eliminar la escuela "${schoolName}"? Esta acción no se puede deshacer.`)) {
            return
        }
        isDeleting.value = true
        router.delete(route('admin.schools.destroy', schoolId), {
            onFinish: () => { isDeleting.value = false },
        })
    }

    function toggleStatus(schoolId: number) {
        isToggling.value = true
        router.patch(route('admin.schools.toggle', schoolId), {}, {
            onFinish: () => { isToggling.value = false },
            preserveScroll: true,
        })
    }

    return { isDeleting, isToggling, deleteSchool, toggleStatus }
}
