import { computed, onMounted, ref } from 'vue'

type Appearance = 'light' | 'dark' | 'system'

function applyTheme(appearance: Appearance) {
    const isDark =
        appearance === 'dark' ||
        (appearance === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches)
    document.documentElement.classList.toggle('dark', isDark)
}

function mediaQueryListener(this: MediaQueryList) {
    const stored = localStorage.getItem('appearance') as Appearance | null
    if (!stored || stored === 'system') {
        applyTheme('system')
    }
}

export function useAppearance() {
    const appearance = ref<Appearance>('system')

    onMounted(() => {
        const stored = localStorage.getItem('appearance') as Appearance | null
        appearance.value = stored ?? 'system'
        applyTheme(appearance.value)
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', mediaQueryListener)
    })

    function updateAppearance(value: Appearance) {
        appearance.value = value
        localStorage.setItem('appearance', value)
        applyTheme(value)
    }

    const isDark = computed(() =>
        appearance.value === 'dark' ||
        (appearance.value === 'system'
            && typeof window !== 'undefined'
            && window.matchMedia('(prefers-color-scheme: dark)').matches)
    )

    function toggleAppearance() {
        updateAppearance(isDark.value ? 'light' : 'dark')
    }

    return {
        isDark,
        toggleAppearance,
        appearance,
        updateAppearance,
        theme: appearance,
        setTheme: updateAppearance,
    }
}
