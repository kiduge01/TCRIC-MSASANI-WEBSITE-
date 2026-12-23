/* Sign-in pages: the eye shows the password while you check it. It hides again when the form is sent, so browsers and phones do not remember it as ordinary text. */
(() => {
  document.querySelectorAll('.eyed').forEach(box => {
    const input = box.querySelector('input'), eye = box.querySelector('.eye');
    const show = on => {
      input.type = on ? 'text' : 'password';
      eye.setAttribute('aria-pressed', on);
      eye.setAttribute('aria-label', on ? 'Hide the password' : 'Show the password');
    };
    eye.hidden = false;
    input.autocapitalize = 'none';
    input.spellcheck = false;
    eye.addEventListener('click', () => { const at = input.selectionStart; show(input.type === 'password'); input.focus(); input.setSelectionRange(at, at); });
    input.form.addEventListener('submit', () => show(false));
  });
})();
