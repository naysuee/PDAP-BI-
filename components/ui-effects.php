<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
  html { scroll-behavior: smooth; }
  body { transition: background-color .25s ease, color .25s ease; }
  body:not(.ui-ready) main { opacity: 0; transform: translateY(6px); }
  body.ui-ready main { opacity: 1; transform: translateY(0); transition: opacity .3s ease, transform .3s ease; }
  button, a, input, select, textarea { transition: color .2s ease, background-color .2s ease, border-color .2s ease, box-shadow .2s ease, transform .2s ease; }
  button:not(:disabled):active, .sidebar-link:active { transform: scale(.98); }
  #appLoadingOverlay { position: fixed; inset: 0; z-index: 9999; display: flex; align-items: center; justify-content: center; background: rgba(15, 23, 42, .42); opacity: 0; visibility: hidden; backdrop-filter: blur(2px); transition: opacity .2s ease, visibility .2s ease; }
  #appLoadingOverlay.is-visible { opacity: 1; visibility: visible; }
  .app-loader-card { display: flex; align-items: center; gap: .75rem; padding: 1rem 1.25rem; border-radius: .75rem; color: #fff; background: rgba(15, 23, 42, .92); box-shadow: 0 16px 32px rgba(15, 23, 42, .28); transform: translateY(8px) scale(.98); transition: transform .2s ease; }
  #appLoadingOverlay.is-visible .app-loader-card { transform: translateY(0) scale(1); }
  .app-spinner { width: 1.25rem; height: 1.25rem; border: 3px solid rgba(255,255,255,.3); border-top-color: #fff; border-radius: 50%; animation: app-spin .75s linear infinite; }
  @keyframes app-spin { to { transform: rotate(360deg); } }
  @media (prefers-reduced-motion: reduce) { *, *::before, *::after { scroll-behavior: auto !important; animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; } }
</style>
