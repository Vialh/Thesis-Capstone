<style>
    /* Native page transitions keep navigation and form behavior intact. */
    @view-transition { navigation: auto; }
    .sidebar { view-transition-name: sidebar; }
    ::view-transition-group(root),
    ::view-transition-group(sidebar) { animation-duration: 120ms; }
    ::view-transition-old(sidebar),
    ::view-transition-new(sidebar) { animation: none; mix-blend-mode: normal; }
    @media (prefers-reduced-motion: reduce) {
        ::view-transition-group(*) { animation-duration: 0s; }
    }
</style>
