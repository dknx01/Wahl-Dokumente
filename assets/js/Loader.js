export default class Loader {
    constructor() {
        this.loader = document.querySelector('.loader');
    }
    show() {
        this.loader.classList.remove('hide');
    }
    hide() {
        this.loader.classList.add('hide');
    }
}
