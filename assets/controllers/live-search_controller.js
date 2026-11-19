import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['input'];
    static values = {
        minLength: { type: Number, default: 3 },
        delay: { type: Number, default: 300 },
    };

    connect() {
        this.lastEffectiveTerm = this.effectiveTerm();
    }

    disconnect() {
        clearTimeout(this.timeout);
    }

    input() {
        clearTimeout(this.timeout);

        const term = this.effectiveTerm();
        if (term === this.lastEffectiveTerm) {
            return;
        }

        this.timeout = setTimeout(() => {
            this.lastEffectiveTerm = term;
            this.element.requestSubmit();
        }, this.delayValue);
    }

    // unter der Mindestlänge zählt der Suchbegriff als leer
    effectiveTerm() {
        const term = this.inputTarget.value.trim();

        return term.length >= this.minLengthValue ? term : '';
    }
}
