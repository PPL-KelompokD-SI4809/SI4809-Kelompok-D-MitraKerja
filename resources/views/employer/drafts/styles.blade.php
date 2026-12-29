@push('styles')
<style>
    .vacancy-ui .vacancy-skills-editor { margin-top: .5rem; border: 1px solid #cbd5e1; border-radius: .5rem; background: #fff; transition: border-color .18s ease, box-shadow .18s ease; }
    .vacancy-ui .vacancy-skills-editor:focus-within { border-color: #2563eb; box-shadow: 0 0 0 3px #dbeafe; }
    .vacancy-ui .vacancy-skills-tags { display: flex; flex-wrap: wrap; gap: .4rem; padding: .75rem .75rem 0; }
    .vacancy-ui .vacancy-skills-tags[hidden] { display: none; }
    .vacancy-ui .vacancy-skill-tag { display: inline-flex; align-items: center; gap: .35rem; max-width: 100%; padding: .25rem .35rem .25rem .65rem; border-radius: .45rem; background: #eaf2ff; color: #174b9c; font-size: .8125rem; overflow-wrap: anywhere; }
    .vacancy-ui .vacancy-language-level { max-width: 100%; padding: .3rem; border: 1px solid #bdd2ef; border-radius: .35rem; background: #fff; color: #174b9c; font-size: .8125rem; }
    .vacancy-ui .vacancy-language-wrap { display: block; min-width: 12rem; }
    .vacancy-ui .vacancy-language-wrap .vacancy-select-trigger { margin-top: 0; min-height: 40px; padding: .5rem .7rem; }
    .vacancy-ui .vacancy-language-wrap .vacancy-menu { min-width: 15rem; }
    .vacancy-ui .experience-add, .vacancy-ui .experience-remove { display: inline-flex; align-items: center; justify-content: center; gap: .45rem; min-height: 40px; border-radius: .5rem; color: #0055df; cursor: pointer; }
    .vacancy-ui .experience-add { padding: .55rem .8rem; font-size: .875rem; font-weight: 600; }
    .vacancy-ui .experience-remove { justify-self: end; width: 40px; color: #607493; }
    .vacancy-ui .experience-remove[hidden] { display: none; }
    .vacancy-ui .experience-add svg, .vacancy-ui .experience-remove svg { width: 1.2rem; height: 1.2rem; }
    .vacancy-ui .experience-add:hover, .vacancy-ui .experience-remove:hover { background: #eff6ff; color: #0055df; }
    .vacancy-ui .experience-add:focus-visible, .vacancy-ui .experience-remove:focus-visible { outline: 2px solid #2563eb; outline-offset: 2px; }
    .vacancy-ui .vacancy-skill-remove { display: grid; place-items: center; flex: none; width: 1.5rem; height: 1.5rem; border-radius: .3rem; font-size: 1.1rem; cursor: pointer; }
    .vacancy-ui .vacancy-skill-remove:hover, .vacancy-ui .vacancy-skill-remove:focus-visible { background: #d2e4ff; outline: 2px solid #2563eb; outline-offset: 1px; }
    .vacancy-ui .vacancy-skills-row { display: flex; align-items: center; gap: .5rem; padding: .35rem .5rem .35rem .85rem; }
    .vacancy-ui .vacancy-skills-entry { min-width: 0; flex: 1; height: 2.25rem; border: 0; padding: 0; background: transparent; color: #0f172a; font-size: .875rem; outline: none; box-shadow: none; }
    .vacancy-ui .vacancy-skills-add { flex: none; min-height: 2.5rem; padding: .5rem .75rem; border-radius: .4rem; color: #0055df; font-size: .8125rem; font-weight: 600; cursor: pointer; }
    .vacancy-ui .vacancy-skills-add:disabled { color: #94a3b8; cursor: not-allowed; }
    .vacancy-ui .vacancy-skills-add:not(:disabled):hover, .vacancy-ui .vacancy-skills-add:focus-visible { background: #eff6ff; outline: 2px solid #2563eb; outline-offset: 1px; }
    .vacancy-ui .vacancy-skills-notice { margin-top: .35rem; color: #425b7b; font-size: .75rem; }
    .vacancy-ui .vacancy-skills-notice:empty { display: none; }
    .vacancy-ui .vacancy-field-error { margin-top: .4rem; color: #b42332; font-size: .75rem; line-height: 1.4; }
    .vacancy-ui .vacancy-invalid { border-color: #c93243 !important; }
    .vacancy-ui .vacancy-back, .vacancy-ui .vacancy-action { display: inline-flex; align-items: center; gap: .5rem; padding: .3rem .5rem; }
    .vacancy-ui .vacancy-back { margin-inline-start: -.5rem; }
    .vacancy-ui input, .vacancy-ui select, .vacancy-ui textarea { transition: border-color .18s ease, box-shadow .18s ease, background-color .18s ease; }
    .vacancy-ui input:hover, .vacancy-ui select:hover, .vacancy-ui textarea:hover { border-color: #8daedb; }
    .vacancy-ui .vacancy-button { transition: background-color .18s ease, box-shadow .18s ease, transform .18s ease; }
    .vacancy-ui .vacancy-button:hover { transform: translateY(-2px); box-shadow: 0 7px 16px rgb(0 85 223 / .18); }
    .vacancy-ui .vacancy-button:active { transform: translateY(0); }
    .vacancy-ui .vacancy-card { transition: border-color .18s ease, box-shadow .18s ease, transform .18s ease; }
    .vacancy-ui .vacancy-card:hover, .vacancy-ui .vacancy-card:focus-within { border-color: #a8c9fa; box-shadow: 0 8px 22px rgb(33 76 132 / .08); }
    @media (prefers-reduced-motion: reduce) { .vacancy-ui *, .vacancy-ui *::before, .vacancy-ui *::after { transition: none !important; animation: none !important; } .vacancy-ui .vacancy-button:hover { transform: none; } }
</style>
@endpush
