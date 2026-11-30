import { computed } from 'vue'
import {
    ArcElement,
    BarElement,
    CategoryScale,
    Chart as ChartJS,
    Legend,
    LinearScale,
    Tooltip,
} from 'chart.js'
import { useThemeStore } from '@/stores/theme'

// Chart.js es "modular": registramos SOLO las piezas que usamos (dona y barras).
// Así el bundle final no incluye tipos de gráfico que no necesitamos.
ChartJS.register(ArcElement, BarElement, CategoryScale, LinearScale, Tooltip, Legend)

/**
 * Colores de texto y de líneas para los gráficos según el tema (claro/oscuro).
 * Chart.js dibuja en un <canvas>, así que las clases dark: de Tailwind no le llegan:
 * hay que pasarle los colores a mano, y como es "computed", cambian al cambiar el tema.
 */
export function useChartTheme() {
    const theme = useThemeStore()

    const textColor = computed(() => (theme.isDark ? '#cbd5e1' : '#475569')) // slate-300 / slate-600
    const gridColor = computed(() => (theme.isDark ? '#1e293b' : '#e2e8f0')) // slate-800 / slate-200
    const surfaceColor = computed(() => (theme.isDark ? '#0f172a' : '#ffffff')) // fondo de la tarjeta

    return { textColor, gridColor, surfaceColor }
}