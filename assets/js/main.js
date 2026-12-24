document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.querySelector('.nav-toggle');
    const navigation = document.querySelector('.nav-links');

    if (toggle && navigation) {
        toggle.addEventListener('click', () => {
            const expanded = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', String(!expanded));
            navigation.classList.toggle('is-open', !expanded);
        });
    }

    document.querySelectorAll('.delete-note-form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm('Are you sure you want to delete this note?')) {
                event.preventDefault();
            }
        });
    });
});
