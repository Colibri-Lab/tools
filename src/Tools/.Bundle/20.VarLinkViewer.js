/**
 * Shows a theme variable reference var(--name) as a link icon with the referenced variable name
 * @class
 * @extends Colibri.UI.Viewer
 * @memberof App.Modules.Tools
 */
App.Modules.Tools.VarLinkViewer = class extends Colibri.UI.Viewer {

    /**
     * @constructor
     * @param {string} name name of component
     * @param {Element|Colibri.UI.component} container container of component
     * @param {Element|string|null} element element to generate childs
     * @param {Colibri.UI.Component|null} root root component
     */
    constructor(name, container, element = null, root = null) {
        super(name, container, element || Colibri.UI.Templates['App.Modules.Tools.VarLinkViewer'], root);
        this.AddClass('app-modules-tools-varlinkviewer');

        /**
         * Referenced variable name text
         * @private
         * @type {Colibri.UI.TextSpan}
         */
        this._titleSpan = this.Children('title');

        /**
         * Raw cell value
         * @private
         * @type {string}
         */
        this._rawValue = '';

        /**
         * Referenced variable name
         * @private
         * @type {string}
         */
        this._varName = '';

        this.toolTip = '#{tools-varlinkviewer-goto}';
    }

    /**
     * Extracts the referenced variable name from a var(--name) value
     * @public
     * @static
     * @param {*} value value to parse
     * @returns {string} referenced variable name or an empty string
     */
    static ParseVarName(value) {
        const match = String(value ?? '').match(/var\(\s*--([\w-]+)/);
        return match ? match[1] : '';
    }

    /**
     * Value
     * @type {string}
     */
    get value() {
        return this._rawValue;
    }

    /**
     * Value
     * @type {string}
     */
    set value(value) {
        this._rawValue = this._convertProperty('String', value ?? '');
        this._showValue();
    }

    /**
     * Referenced variable name
     * @type {string}
     */
    get varName() {
        return this._varName;
    }

    /**
     * @ignore
     * @private
     */
    _showValue() {
        this._varName = App.Modules.Tools.VarLinkViewer.ParseVarName(this._rawValue);
        this._titleSpan.value = this._varName || this._rawValue;
    }

}
Colibri.UI.Viewer.Register('App.Modules.Tools.VarLinkViewer', '#{tools-varlinkviewer-goto}');
