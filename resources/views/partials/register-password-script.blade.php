<script>
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.passwordToggle);
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.querySelector('[data-eye-slash]').toggleAttribute('hidden', !show);
            button.setAttribute('aria-pressed', String(show));
            const label = show ? button.dataset.hideLabel : button.dataset.showLabel;
            button.setAttribute('aria-label', label);
            button.title = label;
        });
    });
</script>
