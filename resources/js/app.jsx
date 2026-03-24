import './bootstrap'
import { createInertiaApp } from '@inertiajs/react'
import { createRoot } from 'react-dom/client'
import { route } from 'ziggy-js'

window.route = route

// Apply saved theme before first render to avoid flash
const savedTheme = JSON.parse(localStorage.getItem('theme') || 'null')?.state?.theme
if (savedTheme === 'dark') {
    document.documentElement.classList.add('dark')
}

createInertiaApp({
    title: (title) => `${title} - ${import.meta.env.VITE_APP_NAME}`,
    resolve: (name) => {
        const pages = import.meta.glob('./pages/**/*.jsx', { eager: true })
        return pages[`./pages/${name}.jsx`]
    },
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />)
    },
})
