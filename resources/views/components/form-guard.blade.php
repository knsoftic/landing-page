<script>
    // A second press of the same button does not send the form again.
    document.addEventListener('submit', (event) => {
        if (event.target.dataset.sent) return event.preventDefault();
        event.target.dataset.sent = 'yes';
        event.submitter?.setAttribute('aria-disabled', 'true');
    });
    window.addEventListener('pageshow', () => document.querySelectorAll('form[data-sent]').forEach((form) => {
        delete form.dataset.sent;
        form.querySelector('[aria-disabled]')?.removeAttribute('aria-disabled');
    }));
</script>
