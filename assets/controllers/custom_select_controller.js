import { Controller } from '@hotwired/stimulus';

/*
 * Ersetzt optisch ein natives <select> durch eine eigene Liste,
 * damit z. B. die Hover-Farbe der Optionen frei stylebar ist
 * (bei nativen <select>-Options ist das browserübergreifend nicht möglich).
 *
 * Das native <select> bleibt im DOM und hält den echten Formular-Wert,
 * es wird nur visuell versteckt. Ohne JavaScript bleibt es sichtbar
 * und normal bedienbar (progressive enhancement).
 */
export default class extends Controller {
    static targets = ['native', 'trigger', 'label', 'list'];

    connect() {
        this.element.classList.add('custom-select--enhanced');
        this.nativeTarget.hidden = true;
        this.nativeTarget.style.setProperty('display', 'none', 'important');
        this.isOpen = false;
        this.close();
        this.syncLabelFromNative();

        this.onOutsideClick = this.onOutsideClick.bind(this);
        this.onKeydown = this.onKeydown.bind(this);
    }

    disconnect() {
        document.removeEventListener('click', this.onOutsideClick);
        document.removeEventListener('keydown', this.onKeydown);
    }

    toggle() {
        this.isOpen ? this.close() : this.open();
    }

    open() {
        this.listTarget.hidden = false;
        this.isOpen = true;
        document.addEventListener('click', this.onOutsideClick);
        document.addEventListener('keydown', this.onKeydown);
    }

    close() {
        this.listTarget.hidden = true;
        this.isOpen = false;
        document.removeEventListener('click', this.onOutsideClick);
        document.removeEventListener('keydown', this.onKeydown);
    }

    select(event) {
        const option = event.currentTarget;

        this.nativeTarget.value = option.dataset.value;
        this.nativeTarget.dispatchEvent(new Event('change', { bubbles: true }));

        this.labelTarget.textContent = option.textContent.trim();
        this.markSelected(option);
        this.close();
        this.triggerTarget.focus();
    }

    highlight(event) {
        this.clearHighlight();
        event.currentTarget.classList.add('custom-select__option--highlighted');
    }

    clearHighlight() {
        this.listTarget
            .querySelectorAll('.custom-select__option--highlighted')
            .forEach((el) => el.classList.remove('custom-select__option--highlighted'));
    }

    markSelected(selectedOption) {
        this.listTarget.querySelectorAll('.custom-select__option').forEach((el) => {
            el.classList.toggle('custom-select__option--selected', el === selectedOption);
        });
    }

    syncLabelFromNative() {
        const selected = this.nativeTarget.selectedOptions[0];
        if (selected) {
            this.labelTarget.textContent = selected.textContent.trim();
        }
    }

    onOutsideClick(event) {
        if (!this.element.contains(event.target)) {
            this.close();
        }
    }

    onKeydown(event) {
        if (event.key === 'Escape') {
            this.close();
            this.triggerTarget.focus();
        }
    }
}
