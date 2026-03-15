import { router } from '@inertiajs/vue3'
import { ref } from 'vue'

export function useStudents(schoolSlug: string) {
    const isProcessing = ref(false)

    function toggleStatus(studentId: number, reason?: string) {
        isProcessing.value = true
        router.patch(
            route('school.students.toggle', {
                school: schoolSlug,
                student: studentId,
            }),
            { reason: reason ?? null },
            {
                preserveScroll: true,
                onFinish: () => { isProcessing.value = false },
            }
        )
    }

    function deleteStudent(studentId: number, name: string) {
        if (!confirm(`¿Eliminar permanentemente al alumno "${name}"?`)) return
        isProcessing.value = true
        router.delete(
            route('school.students.destroy', {
                school: schoolSlug,
                student: studentId,
            }),
            { onFinish: () => { isProcessing.value = false } }
        )
    }

    function removeGuardian(
        studentId: number,
        guardianId: number
    ) {
        if (!confirm('¿Eliminar este tutor del alumno?')) return
        router.delete(
            route('school.students.guardians.destroy', {
                school:   schoolSlug,
                student:  studentId,
                guardian: guardianId,
            }),
            { preserveScroll: true }
        )
    }

    return { isProcessing, toggleStatus, deleteStudent, removeGuardian }
}