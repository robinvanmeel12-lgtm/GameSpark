for (const field of document.querySelectorAll('[data-auto-submit]')) {
    field.addEventListener('change', () => field.form.requestSubmit());
}

const noteField = document.querySelector('[data-note-limit]');
const noteCount = document.getElementById('note-count');
if (noteField && noteCount) {
    const limit = Number(noteField.dataset.noteLimit);

    function updateNoteCount() {
        const length = Array.from(noteField.value).length;
        const overLimit = length > limit;
        noteCount.textContent = `${length} / ${limit} tekens${overLimit ? ' · te veel' : ''}`;
        noteCount.classList.toggle('game-field-error', overLimit);
    }

    noteField.addEventListener('input', updateNoteCount);
    updateNoteCount();
}

for (const cover of document.querySelectorAll('.cover-image')) {
    cover.addEventListener('error', () => { cover.hidden = true; });
    if (cover.complete && cover.naturalWidth === 0) {
        cover.hidden = true;
    }
}

const mobileMenu = document.querySelector('.mobile-menu');
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && mobileMenu.open) {
        mobileMenu.open = false;
        mobileMenu.querySelector('summary').focus();
    }
});
