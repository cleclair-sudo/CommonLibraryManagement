(function () {
    document.querySelectorAll('.calsys-career-form').forEach(function (form) {
        var button = form.querySelector('button[type="submit"]');
        var error = form.querySelector('[data-calsys-career-error]');
        var defaultError = error.textContent;
        var pending = false;

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            if (pending) {
                return;
            }
            pending = true;
            button.disabled = true;
            error.hidden = true;
            error.textContent = defaultError;

            var data = new URLSearchParams();
            data.set('action', 'calsys_career_application_nonce');
            data.set('career_id', form.elements.career_id.value);
            fetch(form.dataset.nonceUrl, {
                method: 'POST',
                credentials: 'same-origin',
                cache: 'no-store',
                body: data
            }).then(function (response) {
                return response.json().then(function (result) {
                    if (!response.ok) {
                        if (result.data && typeof result.data.message === 'string') {
                            error.textContent = result.data.message;
                        }
                        throw new Error('Unable to refresh application nonce');
                    }
                    return result;
                });
            }).then(function (result) {
                if (!result.success || !result.data || typeof result.data.nonce !== 'string' || !result.data.nonce) {
                    throw new Error('Invalid application nonce response');
                }
                form.elements._wpnonce.value = result.data.nonce;
                form.submit();
            }).catch(function () {
                pending = false;
                button.disabled = false;
                error.hidden = false;
            });
        });
    });
}());
