import { Link } from '@inertiajs/react'

const features = [
    {
        title: 'Laravel 12',
        description: 'Powered by the latest Laravel framework with streamlined application structure and modern PHP 8.2 features.',
        icon: (
            <svg viewBox="0 0 50 52" className="h-6 w-6" fill="none">
                <path d="M49.626 11.564a.809.809 0 0 1 .028.209v10.972a.8.8 0 0 1-.402.694l-9.209 5.302V39.25c0 .286-.152.55-.4.694L20.42 51.01c-.044.025-.092.041-.14.058-.018.006-.035.017-.054.022a.805.805 0 0 1-.41 0c-.022-.006-.042-.018-.063-.026-.044-.016-.09-.03-.132-.054L.402 39.944A.801.801 0 0 1 0 39.25V6.334c0-.072.01-.143.028-.212.007-.025.02-.048.029-.073.012-.030.021-.062.038-.09.013-.020.030-.036.044-.054.022-.028.041-.058.068-.083.018-.016.040-.026.060-.040.028-.020.055-.044.086-.060h.001L10.21.279c.248-.144.553-.144.8 0l9.847 5.678h.001c.030.017.055.040.083.059.021.014.043.024.062.040.026.025.046.054.067.082.015.019.031.036.044.056.017.028.026.060.038.090.010.026.022.049.029.075.018.070.028.140.028.212v20.556l8.008-4.616V11.773c0-.072.01-.143.028-.212.007-.025.02-.048.029-.073.012-.030.021-.062.038-.090.013-.020.030-.036.044-.054.022-.028.041-.058.068-.083.018-.016.040-.026.060-.040.028-.020.055-.044.086-.060h.001l9.847-5.678c.248-.145.553-.145.8 0l9.848 5.678c.032.017.057.040.086.059.020.014.042.024.061.040.026.025.046.054.068.082.014.019.031.036.044.056.017.028.026.060.038.090.010.026.022.049.028.075zm-1.572 10.757V13.130l-3.363 1.938-4.646 2.678v9.190l8.010-4.615zm-9.61 16.505V29.615l-4.57 2.619-13.062 7.481v9.328l17.633-10.217zM1.602 7.719V38.551l17.634 10.172V39.40L9.41 34.185l-.003-.002-.004-.002c-.031-.018-.057-.042-.086-.062-.019-.014-.042-.025-.060-.040-.025-.025-.044-.054-.066-.082-.015-.020-.032-.037-.045-.058-.016-.027-.026-.058-.037-.088-.011-.028-.023-.052-.030-.080a.81.81 0 0 1-.028-.208V9.383L5.49 6.706 1.602 7.720zm8.8-5.994L2.405 6.334l7.997 4.614 7.997-4.614L10.4 1.726zm4.048 28.272 4.645-2.678V7.719L15.230 9.657l-3.363 1.938v19.601l2.580-1.198zm15.440-8.975-7.997 4.614 7.997 4.615 7.997-4.615-7.997-4.614zm-.801 10.605-4.646-2.678-3.363-1.938v4.604l4.646 2.678 3.363 1.938v-4.602zm1.602 0v4.602l7.994-4.608v-4.589l-7.994 4.595z" fill="currentColor"/>
            </svg>
        ),
    },
    {
        title: 'Inertia.js v2',
        description: 'Full SPA experience without the complexity. Server-side routing with React for a seamless developer experience.',
        icon: (
            <svg viewBox="0 0 32 32" className="h-6 w-6" fill="currentColor">
                <path d="M9.335 14.67L0 19.987l9.335 5.316V14.67zm13.33 0v10.633L32 19.987l-9.335-5.317zm-6.665 0v10.633l9.335-5.317-9.335-5.316zM9.335 6.697v10.632l9.335-5.316L9.335 6.697z"/>
            </svg>
        ),
    },
    {
        title: 'React 19',
        description: 'Latest React with concurrent features. Component-based UI architecture for building rich, interactive interfaces.',
        icon: (
            <svg viewBox="0 0 24 24" className="h-6 w-6" fill="currentColor">
                <path d="M12 9.861A2.139 2.139 0 1 0 12 14.139 2.139 2.139 0 1 0 12 9.861zM6.008 16.255l-.472-.12C2.018 15.246 0 13.737 0 11.996s2.018-3.25 5.536-4.139l.472-.12.12.472c.27 1.071.63 2.115 1.07 3.112l.1.237-.1.237a12.583 12.583 0 0 0-1.07 3.111l-.12.472zm.236-7.688C3.44 9.369 1.5 10.629 1.5 11.996c0 1.367 1.94 2.627 4.744 3.43a13.012 13.012 0 0 1 .944-3.43 13.012 13.012 0 0 1-.944-3.43zm12.748 7.688-.12-.472a12.583 12.583 0 0 0-1.07-3.111l-.1-.237.1-.237c.44-.997.8-2.041 1.07-3.112l.12-.472.472.12C22.982 8.746 25 10.255 25 11.996s-2.018 3.25-5.536 4.139l-.472.12zm.236-7.688a13.012 13.012 0 0 1-.944 3.43c1.88.622 3.267 1.471 3.867 2.258.12-.4.18-.82.18-1.26 0-1.367-1.94-2.627-4.744-3.43a13.012 13.012 0 0 1 .641-1zm-6.02 15.556l-.387-.273c-2.82-1.99-4.62-4.55-4.62-7.854s1.8-5.864 4.62-7.854l.387-.273.387.273c2.82 1.99 4.62 4.55 4.62 7.854s-1.8 5.864-4.62 7.854l-.387.273zm0-14.9c-2.33 1.73-3.82 3.97-3.82 7.046s1.49 5.316 3.82 7.046c2.33-1.73 3.82-3.97 3.82-7.046s-1.49-5.316-3.82-7.046z"/>
            </svg>
        ),
    },
    {
        title: 'shadcn/ui',
        description: 'Beautiful, accessible components built on Radix UI. New York style with full dark mode support out of the box.',
        icon: (
            <svg viewBox="0 0 24 24" className="h-6 w-6" fill="currentColor">
                <path d="M0 0h10.928v.792H0zm22.208 22.056H24V24h-1.792zM11.088 0H24v13.152h-.792V.792H11.088z"/>
            </svg>
        ),
    },
    {
        title: 'Tailwind CSS v4',
        description: 'CSS-first configuration with @theme directive. Utility-first styling with no separate config file needed.',
        icon: (
            <svg viewBox="0 0 24 24" className="h-6 w-6" fill="currentColor">
                <path d="M12.001 4.8c-3.2 0-5.2 1.6-6 4.8 1.2-1.6 2.6-2.2 4.2-1.8.913.228 1.565.89 2.288 1.624C13.666 10.618 15.027 12 18.001 12c3.2 0 5.2-1.6 6-4.8-1.2 1.6-2.6 2.2-4.2 1.8-.913-.228-1.565-.89-2.288-1.624C16.337 6.182 14.976 4.8 12.001 4.8zm-6 7.2c-3.2 0-5.2 1.6-6 4.8 1.2-1.6 2.6-2.2 4.2-1.8.913.228 1.565.89 2.288 1.624 1.177 1.194 2.538 2.576 5.512 2.576 3.2 0 5.2-1.6 6-4.8-1.2 1.6-2.6 2.2-4.2 1.8-.913-.228-1.565-.89-2.288-1.624C10.337 13.382 8.976 12 6.001 12z"/>
            </svg>
        ),
    },
    {
        title: 'Admin Dashboard',
        description: 'Full-featured admin panel with sidebar navigation, data tables, charts, user management, and settings pages.',
        icon: (
            <svg viewBox="0 0 24 24" className="h-6 w-6" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                <rect width="7" height="9" x="3" y="3" rx="1"/>
                <rect width="7" height="5" x="14" y="3" rx="1"/>
                <rect width="7" height="9" x="14" y="12" rx="1"/>
                <rect width="7" height="5" x="3" y="16" rx="1"/>
            </svg>
        ),
    },
]

export default function Home() {
    return (
        <div className="min-h-screen bg-background text-foreground">
            {/* Nav */}
            <header className="border-b border-border">
                <div className="container flex h-14 items-center justify-between">
                    <span className="font-semibold">AdminPanel</span>
                    <div className="flex items-center gap-3">
                        <Link
                            href={route('login')}
                            className="text-sm text-muted-foreground hover:text-foreground transition-colors"
                        >
                            Log in
                        </Link>
                        <Link
                            href={route('register')}
                            className="rounded-md bg-foreground px-3 py-1.5 text-sm font-medium text-background hover:bg-foreground/90 transition-colors"
                        >
                            Get started
                        </Link>
                    </div>
                </div>
            </header>

            {/* Hero */}
            <section className="border-b border-border py-24">
                <div className="container flex flex-col items-center gap-6 text-center">
                    <div className="rounded-full border border-border bg-muted px-3 py-1 text-xs text-muted-foreground">
                        Laravel 12 · Inertia v2 · React 19
                    </div>
                    <h1 className="max-w-2xl text-4xl font-bold tracking-tight sm:text-5xl lg:text-6xl">
                        A modern admin panel starter kit
                    </h1>
                    <p className="max-w-xl text-base text-muted-foreground sm:text-lg">
                        Built with Laravel, Inertia.js, React, and shadcn/ui. Everything you need to ship a production-ready admin dashboard — fast.
                    </p>
                    <div className="flex flex-wrap items-center justify-center gap-3">
                        <Link
                            href={route('register')}
                            className="rounded-md bg-foreground px-5 py-2.5 text-sm font-medium text-background hover:bg-foreground/90 transition-colors"
                        >
                            Get started
                        </Link>
                        <Link
                            href={route('login')}
                            className="rounded-md border border-border px-5 py-2.5 text-sm font-medium hover:bg-muted transition-colors"
                        >
                            Log in
                        </Link>
                    </div>
                </div>
            </section>

            {/* Features */}
            <section className="py-20">
                <div className="container">
                    <div className="mb-12 text-center">
                        <h2 className="text-2xl font-bold tracking-tight sm:text-3xl">Everything included</h2>
                        <p className="mt-2 text-muted-foreground">A solid foundation so you can focus on building your product.</p>
                    </div>
                    <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        {features.map((feature) => (
                            <div
                                key={feature.title}
                                className="rounded-lg border border-border bg-card p-6"
                            >
                                <div className="mb-4 flex h-10 w-10 items-center justify-center rounded-md border border-border bg-muted text-foreground">
                                    {feature.icon}
                                </div>
                                <h3 className="mb-1.5 font-semibold">{feature.title}</h3>
                                <p className="text-sm text-muted-foreground">{feature.description}</p>
                            </div>
                        ))}
                    </div>
                </div>
            </section>

            {/* CTA */}
            <section className="border-t border-border py-20">
                <div className="container flex flex-col items-center gap-4 text-center">
                    <h2 className="text-2xl font-bold tracking-tight sm:text-3xl">Ready to get started?</h2>
                    <p className="max-w-md text-muted-foreground">Create an account and explore the dashboard in seconds.</p>
                    <Link
                        href={route('register')}
                        className="mt-2 rounded-md bg-foreground px-5 py-2.5 text-sm font-medium text-background hover:bg-foreground/90 transition-colors"
                    >
                        Create an account
                    </Link>
                </div>
            </section>

            {/* Footer */}
            <footer className="border-t border-border py-6">
                <div className="container flex items-center justify-center">
                    <p className="text-xs text-muted-foreground">
                        Built with Laravel · Inertia.js · React · shadcn/ui · Tailwind CSS
                    </p>
                </div>
            </footer>
        </div>
    )
}
