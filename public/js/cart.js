/**
 * Cart actions without page reloads.
 *
 * Forms marked with data-cart-form are sent with fetch and answered as JSON.
 * data-cart-form="refresh" also re-renders the cart page section afterwards.
 * Without JavaScript, or if anything unexpected happens, the form is submitted
 * normally and the server redirects as before.
 */
(() => {
    const toastElement = document.getElementById('cart-toast');
    const cartContent = document.getElementById('cart-content');

    function showToast(message, isError = false) {
        if (!toastElement || !window.bootstrap) {
            return;
        }

        toastElement.querySelector('[data-toast-message]').textContent = message;
        toastElement.querySelector('[data-toast-icon]').className = isError
            ? 'bi bi-exclamation-triangle-fill'
            : 'bi bi-check-circle-fill';
        toastElement.classList.toggle('is-error', isError);
        toastElement.querySelector('[data-toast-link]').hidden = isError || Boolean(cartContent);

        bootstrap.Toast.getOrCreateInstance(toastElement, { delay: 3500 }).show();
    }

    function updateBadge(count) {
        const badge = document.querySelector('[data-cart-badge]');
        const link = document.querySelector('[data-cart-link]');

        if (badge) {
            badge.textContent = count > 99 ? '99+' : String(count);
            badge.hidden = count === 0;
            badge.classList.remove('is-bumped');
            void badge.offsetWidth;
            badge.classList.add('is-bumped');
        }

        if (link) {
            link.setAttribute('aria-label', `Cart, ${count} ${count === 1 ? 'item' : 'items'}`);
        }
    }

    async function refreshCart() {
        const response = await fetch(window.location.href, {
            headers: { 'X-Cart-Fragment': 'cart-content', Accept: 'text/html' },
            credentials: 'same-origin',
        });

        if (response.ok) {
            cartContent.innerHTML = await response.text();
        }
    }

    function firstError(payload) {
        const errors = payload && payload.errors ? Object.values(payload.errors) : [];

        return errors.length ? errors[0][0] : (payload && payload.message) || 'Something went wrong. Please try again.';
    }

    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('form[data-cart-form]');

        if (!form || form.dataset.busy === 'true') {
            if (form) {
                event.preventDefault();
            }

            return;
        }

        event.preventDefault();

        const submitter = event.submitter;
        const formData = new FormData(form, submitter);
        const fallBackToNormalSubmit = () => {
            if (submitter && submitter.name) {
                const hidden = Object.assign(document.createElement('input'), {
                    type: 'hidden',
                    name: submitter.name,
                    value: submitter.value,
                });
                form.append(hidden);
            }
            form.submit();
        };

        form.dataset.busy = 'true';
        form.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });

            if (response.status === 401 || response.status === 419) {
                fallBackToNormalSubmit();

                return;
            }

            const payload = await response.json().catch(() => null);

            if (!response.ok) {
                showToast(firstError(payload), true);
            } else {
                updateBadge(payload.cart_count);
                showToast(payload.message);
            }

            if (form.dataset.cartForm === 'refresh' && cartContent) {
                await refreshCart();
            }
        } catch (error) {
            fallBackToNormalSubmit();
        } finally {
            form.dataset.busy = 'false';
            form.removeAttribute('aria-busy');
        }
    });
})();
