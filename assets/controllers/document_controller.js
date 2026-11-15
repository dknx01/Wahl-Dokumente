import { Controller } from '@hotwired/stimulus';
import Utils from "../js/Utils.js";

/*
 * Wird an jedes <li data-id="..."> im Bundesland-Slot gebunden.
 * Ein Klick setzt die src des Turbo-Frames #documents, wodurch
 * Turbo automatisch eine GET-Anfrage an documents/state/{id}
 * schickt und nur den Inhalt des Frames austauscht.
 */
export default class extends Controller {
    constructor() {
        super();
        this.utils = new Utils();
    }
    select(event) {
        const id = event.currentTarget.dataset.id;

        if (!id) {
            return;
        }
        this.utils.getloader().show();
        this.utils.getWindowHelper().hide();

        setTimeout(function (args) {
            const frame = document.getElementById('documents');

            if (frame) {
                frame.src = `/documents/state/${id}`;
            }
            args.utils.getloader().hide();
            args.utils.getWindowHelper().show();

        },250, {utils: this.utils})
    }
}
