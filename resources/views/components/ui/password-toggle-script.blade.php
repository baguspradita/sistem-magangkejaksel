@once
    <script>
        (function () {
            function initPasswordToggles() {
                document.querySelectorAll('[data-password-toggle]').forEach(function (toggleButton) {
                    if (toggleButton.dataset.passwordToggleBound === '1') {
                        return;
                    }

                    var targetId = toggleButton.getAttribute('data-password-toggle');
                    var input = targetId ? document.getElementById(targetId) : null;
                    if (!input) {
                        return;
                    }

                    toggleButton.dataset.passwordToggleBound = '1';

                    var eyeIcon = toggleButton.querySelector('[data-password-icon="eye"]');
                    var eyeOffIcon = toggleButton.querySelector('[data-password-icon="eye-off"]');
                    var showLabel = toggleButton.getAttribute('aria-label') || 'Tampilkan kata sandi';
                    var hideLabel = showLabel.indexOf('Tampilkan ') === 0
                        ? 'Sembunyikan ' + showLabel.slice('Tampilkan '.length)
                        : 'Sembunyikan kata sandi';

                    toggleButton.addEventListener('click', function () {
                        var nextRevealed = input.type === 'password';
                        var nextLabel = nextRevealed ? hideLabel : showLabel;

                        input.type = nextRevealed ? 'text' : 'password';
                        toggleButton.setAttribute('aria-pressed', nextRevealed ? 'true' : 'false');
                        toggleButton.setAttribute('aria-label', nextLabel);
                        toggleButton.setAttribute('title', nextLabel);

                        if (eyeIcon) {
                            eyeIcon.classList.toggle('hidden', nextRevealed);
                        }
                        if (eyeOffIcon) {
                            eyeOffIcon.classList.toggle('hidden', !nextRevealed);
                        }
                    });
                });
            }

            window.initPasswordToggles = initPasswordToggles;
            initPasswordToggles();

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initPasswordToggles);
            }
        })();
    </script>
@endonce
