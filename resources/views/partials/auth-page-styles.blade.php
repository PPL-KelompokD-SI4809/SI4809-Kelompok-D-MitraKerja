    <style>
        .role-choice { position: relative; overflow: hidden; }
        .role-choice::after { content: ''; position: absolute; top: -54px; right: -54px; width: 130px; height: 130px; border: 1px solid #c9dfff; border-radius: 50%; box-shadow: 0 0 0 16px #f1f6ff, 0 0 0 17px #dbeaff; pointer-events: none; }
        .role-choice > * { position: relative; z-index: 1; }
        .role-choice-icon { transition: background-color 250ms ease, color 250ms ease; }
        .role-choice:is(:hover, :focus-visible) .role-choice-icon { background: #cfe2ff; color: #0055df; }
        @media (prefers-reduced-motion: no-preference) {
            .login-form-entrance { animation: login-form-appear 420ms cubic-bezier(.22,1,.36,1) both; }
            @keyframes login-form-appear {
                from { opacity: 0; transform: translateY(12px); }
                to { opacity: 1; transform: translateY(0); }
            }
            .role-choice.is-leaving { transform: translateY(-3px) scale(.97); opacity: .55; transition: transform 320ms cubic-bezier(.22,1,.36,1), opacity 320ms ease; }
            .role-choice { transition: translate 420ms cubic-bezier(.22,1,.36,1), transform 350ms cubic-bezier(.22,1,.36,1), box-shadow 420ms ease, border-color 300ms ease, background-color 300ms ease; }
            .role-choice::after { transition: transform 650ms cubic-bezier(.22,1,.36,1), box-shadow 650ms ease, border-color 650ms ease; }
            .role-choice:is(:hover, :focus-visible)::after { transform: translate(-5px, 5px) scale(1.08); border-color: #aacdfa; box-shadow: 0 0 0 20px #edf5ff, 0 0 0 21px #c9dfff; }
        }
        @media (min-width: 1024px) {
            .jobseeker-showcase { padding: clamp(24px, 4vh, 48px) clamp(32px, 4vw, 64px); }
            .jobseeker-showcase-content { padding: clamp(12px, 3vh, 28px) 0; }
            .jobseeker-example { margin-bottom: clamp(18px, 4vh, 38px); }
            .jobseeker-example-card { padding: clamp(12px, 1.8vh, 20px); }
            .jobseeker-example-card + .jobseeker-example-card { margin-top: 2px; }
            .jobseeker-example-card:nth-of-type(2) { z-index: 3; }
            .jobseeker-example-card:nth-of-type(3) { z-index: 2; }
            .jobseeker-example-card:nth-of-type(4) { z-index: 1; }
            .jobseeker-showcase-title { font-size: clamp(30px, 3vw, 48px); line-height: 1.1; }
            .jobseeker-login-title { font-size: clamp(32px, 3vw, 48px); line-height: 1.08; }
        }
        @media (prefers-reduced-motion: no-preference) {
            .jobseeker-buildings {
                animation: jobseeker-buildings-appear 900ms cubic-bezier(.22, 1, .36, 1) both;
            }
            @keyframes jobseeker-buildings-appear {
                from { opacity: 0; transform: translateY(18px); }
                to { opacity: 1; transform: translateY(0); }
            }
            .jobseeker-example-card {
                transition: translate 300ms cubic-bezier(.22, 1, .36, 1), box-shadow 300ms ease;
                animation: jobseeker-example-appear 750ms cubic-bezier(.22, 1, .36, 1) both;
            }
            .jobseeker-example-card:nth-of-type(3) { animation-delay: 240ms; }
            .jobseeker-example-card:nth-of-type(4) { animation-delay: 480ms; }
            @keyframes jobseeker-example-appear {
                from { opacity: 0; translate: 0 18px; }
                to { opacity: 1; translate: 0 0; }
            }
            .login-role-entrance {
                animation: login-role-appear 520ms cubic-bezier(.22, 1, .36, 1) both;
            }
            .login-role-entrance:nth-child(2) { animation-delay: 140ms; }
            @keyframes login-role-appear {
                from { opacity: 0; transform: translateY(-14px); }
                to { opacity: 1; transform: translateY(0); }
            }
        }
        @media (hover: hover) and (prefers-reduced-motion: no-preference) {
            .jobseeker-example-card:hover {
                z-index: 4;
                translate: 0 -6px;
                box-shadow: 0 18px 32px rgba(19, 60, 122, .16);
            }
        }
    </style>
