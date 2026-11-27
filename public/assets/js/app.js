const base = document.body.dataset.base;
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

function showMessage(element, message) {
    element.textContent = message;
    element.classList.remove('hidden');
}

document.querySelectorAll('[data-api-form]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
            return;
        }

        const error = form.querySelector('[data-form-error]');
        const success = form.querySelector('[data-form-success]');
        error.classList.add('hidden');
        success?.classList.add('hidden');

        try {
            // Un formulaire avec fichier part tel quel (multipart) : le navigateur ajoute lui-même l'en-tête et la frontière.
            const multipart = form.enctype === 'multipart/form-data';
            const response = await fetch(form.action, {
                method: 'POST',
                headers: multipart
                    ? { Accept: 'application/json', 'X-CSRF-Token': csrfToken }
                    : { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-Token': csrfToken },
                body: multipart ? new FormData(form) : JSON.stringify(Object.fromEntries(new FormData(form))),
            });
            const body = await response.json();

            if (!response.ok) {
                throw new Error(body.error ?? 'Une erreur est survenue.');
            }

            if (body.redirect) {
                window.location.href = `${base}${body.redirect}`;
                return;
            }

            showMessage(success, body.message);
            form.querySelectorAll('input[type="password"]').forEach((input) => {
                input.value = '';
            });

            // Message de contact envoyé : le formulaire repart à vide, prêt pour un autre message.
            if ('resetOnSuccess' in form.dataset) {
                form.reset();
                form.querySelectorAll('textarea').forEach((textarea) => textarea.dispatchEvent(new Event('input')));
            }
        } catch (exception) {
            showMessage(error, exception.message);
        }
    });
});

document.querySelectorAll('[data-auth-tab]').forEach((tab) => {
    tab.addEventListener('click', (event) => {
        event.preventDefault();
        document.querySelectorAll('[data-auth-tab]').forEach((other) => {
            other.setAttribute('aria-selected', String(other === tab));
        });
        document.querySelectorAll('[data-auth-panel]').forEach((panel) => {
            panel.hidden = panel.dataset.authPanel !== tab.dataset.authTab;
        });
        history.replaceState(null, '', tab.href);
    });
});

// Compteur de caractères sous les zones de texte limitées (message de contact).
document.querySelectorAll('[data-char-count]').forEach((counter) => {
    const textarea = counter.parentElement.querySelector('textarea');
    const update = () => {
        counter.textContent = `${textarea.value.length} / ${textarea.maxLength}`;
    };

    textarea.addEventListener('input', update);
    update();
});

const revealObserver = new IntersectionObserver((entries) => {
    entries.filter((entry) => entry.isIntersecting).forEach(({ target }) => {
        target.classList.add('is-visible');
        revealObserver.unobserve(target);
    });
}, { threshold: 0.1 });

document.querySelectorAll('[data-reveal]').forEach((element) => revealObserver.observe(element));

document.querySelector('[data-theme-toggle]').addEventListener('click', () => {
    const theme = document.documentElement.dataset.theme === 'light' ? 'dark' : 'light';
    document.documentElement.dataset.theme = theme;
    localStorage.setItem('theme', theme);
});
