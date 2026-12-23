import { onMounted, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { toast } from 'vue-sonner'

type Flash = Partial<Record<'success' | 'error' | 'warning' | 'info', string | null>>

/** Muestra los avisos del servidor, también en la primera carga de la página. */
export function useFlashToasts(): void {
    const page = usePage()

    function notify(flash: Flash | undefined): void {
        if (flash?.success) toast.success(flash.success)
        if (flash?.error) toast.error(flash.error)
        if (flash?.warning) toast.warning(flash.warning)
        if (flash?.info) toast.info(flash.info)
    }

    onMounted(() => notify(page.props.flash as Flash))
    watch(() => page.props.flash, (flash) => notify(flash as Flash), { deep: true })
}
