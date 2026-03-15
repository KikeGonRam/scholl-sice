import { onMounted, ref } from 'vue'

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

    return {
        appearance,
        updateAppearance,
        theme: appearance,
        setTheme: updateAppearance,
    }
}
