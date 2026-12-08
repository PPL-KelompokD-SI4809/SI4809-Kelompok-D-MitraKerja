@push('styles')
<style>
    .vacancy-ui .vacancy-select { appearance: none; -webkit-appearance: none; padding-right: 3rem; cursor: pointer; }
    .vacancy-ui .vacancy-select-wrap { position: relative; }
    .vacancy-ui .vacancy-select-icon { position: absolute; right: 1rem; top: calc(50% + .25rem); width: 1.15rem; height: 1.15rem; color: #315987; pointer-events: none; transform: translateY(-50%); }
    .vacancy-ui .vacancy-select-wrap.is-enhanced > .vacancy-select-icon { display: none; }
    .vacancy-ui .vacancy-select-trigger { display: flex; align-items: center; justify-content: space-between; gap: 1rem; min-height: 46px; text-align: left; cursor: pointer; transition: border-color .18s ease, box-shadow .18s ease; }
    .vacancy-ui .vacancy-select-trigger:hover { border-color: #8daedb; }
    .vacancy-ui .vacancy-select-trigger[aria-expanded="true"] { border-color: #2563eb; box-shadow: 0 0 0 3px rgb(191 219 254 / .7); }
    .vacancy-ui .vacancy-chevron { width: 1.1rem; height: 1.1rem; flex: none; color: #315987; transition: transform .18s ease; }
    .vacancy-ui .vacancy-select-trigger[aria-expanded="true"] .vacancy-chevron { transform: rotate(180deg); }
    .vacancy-ui .vacancy-menu { position: absolute; z-index: 20; top: calc(100% + 6px); left: 0; right: 0; max-height: 16rem; overflow-y: auto; padding: .35rem; border: 1px solid #dce7f6; border-radius: .8rem; background: #fff; box-shadow: 0 12px 28px rgb(21 51 95 / .14); animation: vacancy-menu-in .16s ease-out; }
    .vacancy-ui .vacancy-menu[hidden] { display: none; }
    .vacancy-ui .vacancy-option { display: flex; align-items: center; justify-content: space-between; gap: .75rem; min-height: 42px; border-radius: .5rem; padding: .65rem .8rem; color: #132544; font-size: .875rem; cursor: pointer; }
    .vacancy-ui .vacancy-option:hover, .vacancy-ui .vacancy-option.is-active { background: #eff6ff; }
    .vacancy-ui .vacancy-option[aria-selected="true"] { color: #0055df; font-weight: 600; }
    .vacancy-ui .vacancy-check { width: 1.35rem; height: 1.35rem; flex: none; padding: .2rem; border-radius: 50%; background: #e4efff; color: #0055df; visibility: hidden; }
    .vacancy-ui .vacancy-option[aria-selected="true"]:not([data-placeholder]) .vacancy-check { visibility: visible; }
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
    .vacancy-ui .experience-dialog { width: min(90vw, 420px); margin: auto; padding: 1.75rem; border: 0; border-radius: 1rem; color: #0b1a30; box-shadow: 0 20px 60px rgb(15 40 80 / .2); }
    .vacancy-ui .experience-dialog::backdrop { background: rgb(9 27 53 / .46); }
    .vacancy-ui .experience-dialog h2 { font-size: 1.2rem; font-weight: 700; }
    .vacancy-ui .experience-dialog p { margin-top: .6rem; color: #52647d; font-size: .875rem; line-height: 1.6; }
    .vacancy-ui .experience-dialog-actions { display: flex; justify-content: flex-end; gap: .65rem; margin-top: 1.5rem; }
    .vacancy-ui .experience-dialog-actions button { min-height: 42px; padding: .6rem 1rem; border-radius: .5rem; font-size: .875rem; font-weight: 600; cursor: pointer; }
    .vacancy-ui #cancel-experience-delete { border: 1px solid #cbd5e1; background: #fff; color: #344866; }
    .vacancy-ui #confirm-experience-delete { background: #c93243; color: #fff; }
    .vacancy-ui .experience-dialog-actions button:focus-visible { outline: 2px solid #2563eb; outline-offset: 2px; }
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
    @keyframes vacancy-menu-in { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: translateY(0); } }
    .vacancy-ui .vacancy-back, .vacancy-ui .vacancy-action { display: inline-flex; align-items: center; gap: .5rem; }
    .vacancy-ui .vacancy-arrow { width: 1rem; height: 1rem; flex: none; }
    .vacancy-ui input, .vacancy-ui select, .vacancy-ui textarea { transition: border-color .18s ease, box-shadow .18s ease, background-color .18s ease; }
    .vacancy-ui input:hover, .vacancy-ui select:hover, .vacancy-ui textarea:hover { border-color: #8daedb; }
    .vacancy-ui .vacancy-button { transition: background-color .18s ease, box-shadow .18s ease, transform .18s ease; }
    .vacancy-ui .vacancy-button:hover { transform: translateY(-2px); box-shadow: 0 7px 16px rgb(0 85 223 / .18); }
    .vacancy-ui .vacancy-button:active { transform: translateY(0); }
    .vacancy-ui .vacancy-card { transition: border-color .18s ease, box-shadow .18s ease, transform .18s ease; }
    .vacancy-ui .vacancy-card:hover, .vacancy-ui .vacancy-card:focus-within { border-color: #a8c9fa; box-shadow: 0 8px 22px rgb(33 76 132 / .08); }
    .vacancy-ui .vacancy-action .vacancy-arrow, .vacancy-ui .vacancy-back .vacancy-arrow { transition: transform .18s ease; }
    .vacancy-ui .vacancy-action:hover .vacancy-arrow { transform: translateX(3px); }
    .vacancy-ui .vacancy-back:hover .vacancy-arrow { transform: translateX(-3px); }
    @media (prefers-reduced-motion: reduce) { .vacancy-ui *, .vacancy-ui *::before, .vacancy-ui *::after { transition: none !important; animation: none !important; } .vacancy-ui .vacancy-button:hover, .vacancy-ui .vacancy-action:hover .vacancy-arrow, .vacancy-ui .vacancy-back:hover .vacancy-arrow { transform: none; } }
</style>
@endpush
