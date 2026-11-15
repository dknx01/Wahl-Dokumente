export default class WindowsHelper{
    constructor() {
        this.mainWindow = document.querySelector('.window--main');
    }
    hide() {
        this.mainWindow.classList.add('opacity-50');
    }
    show() {
        this.mainWindow.classList.remove('opacity-50');
    }
}
