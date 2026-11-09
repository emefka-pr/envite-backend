import { createInertiaApp } from '@inertiajs/react'
import { createRoot } from 'react-dom/client'
import type { ComponentType } from 'react'
import { ThemeProvider } from '@/components/shared/theme-provider'
import './../css/app.css'

const pages = import.meta.glob('./pages/**/*.tsx', { eager: true }) as Record<
  string,
  { default: ComponentType }
>

createInertiaApp({
  resolve: (name: string) => {
    const page = pages[`./pages/${name}.tsx`]

    if (!page) {
      throw new Error(`Inertia page not found: ${name}`)
    }

    return page
  },
  setup({ el, App, props }) {
    createRoot(el).render(
      <ThemeProvider>
        <App {...props} />
      </ThemeProvider>
    )
  },
})
