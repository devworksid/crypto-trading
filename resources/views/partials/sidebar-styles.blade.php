{{-- Shared sidebar theming for the admin & user dashboards. Colors are
    driven by CSS variables injected inline on .sidebar-root (from the
    "Sidebar Dashboard" admin settings page), so admins can re-brand both
    sidebars without touching Tailwind classes. Fallback values below
    mirror the original navy sidebar so an untouched theme keeps the same
    look. Loaded after @vite so these rules win the cascade over the
    compiled utility classes at equal specificity. --}}
<style>
    .sidebar-root {
        background-color: var(--sidebar-bg, #06142F);
        border-color: var(--sidebar-border, rgba(0, 0, 0, 0.1));
    }

    .sidebar-root .sidebar-header {
        border-color: var(--sidebar-border, rgba(255, 255, 255, 0.1));
    }

    .sidebar-root .nav-item-link.nav-active {
        background-color: var(--sidebar-active-bg, rgba(255, 255, 255, 0.10));
        color: var(--sidebar-active-text, #FFFFFF);
    }

    .sidebar-root .nav-item-link.nav-active svg {
        color: var(--sidebar-active-text, #FFFFFF);
    }

    .sidebar-root .nav-item-link.nav-inactive {
        color: var(--sidebar-text, #94a3b8);
    }

    .sidebar-root .nav-item-link.nav-inactive svg {
        color: var(--sidebar-icon, #64748b);
    }

    .sidebar-root .nav-item-link:hover {
        color: var(--sidebar-active-text, #FFFFFF);
    }

    .sidebar-root .nav-section-title {
        color: var(--sidebar-section-title, #94a3b8);
    }
</style>