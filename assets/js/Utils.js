import Loader from "./Loader.js";
import WindowsHelper from "./WindowsHelper.js";

export default class Utils {
    constructor() {
        this.loader = new Loader();
        this.mainWindow = new WindowsHelper();
    }

    getloader() {
        return this.loader;
    }
    getWindowHelper() {
        return this.mainWindow;
    }
}
