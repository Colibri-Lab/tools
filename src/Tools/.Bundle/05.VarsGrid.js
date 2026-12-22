/**
 * Vars grid component
 * @class
 * @extends Colibri.UI.Grid
 * @memberof App.Modules.Tools
 */
App.Modules.Tools.VarsGrid = class extends Colibri.UI.Grid {

    /**
     * Creates an instance of VarsGrid.
     * @param {string} name - The name of the component
     * @param {Colibri.UI.Container} container - The container to which the component belongs
     * @constructor
     */
    constructor(name, container) {
        super(name, container);
        this.AddClass('app-vars-grid-component');

        this.AddHandler('CellViewerClicked', this.__thisCellViewerClicked);
    }

    /**
     * Returns the viewer class for a variable value
     * @private
     * @ignore
     * @param {string} type variable type
     * @param {*} value variable value
     * @returns {Function|null} viewer class or null for plain text
     */
    _getValueViewer(type, value) {
        if(App.Modules.Tools.VarLinkViewer.ParseVarName(value)) {
            return App.Modules.Tools.VarLinkViewer;
        }
        if(type === 'color') {
            return Colibri.UI.ColorViewer;
        }
        return null;
    }

    /**
     * Scrolls to the variable referenced by a clicked var(--name) link and selects its row
     * @private
     * @param {Colibri.Events.Event} event event object
     * @param {*} args event arguments
     */
    __thisCellViewerClicked(event, args) {
        const varName = App.Modules.Tools.VarLinkViewer.ParseVarName(args?.value);
        if(!varName) {
            return;
        }

        const row = this.FindRow('data' + varName);
        if(!row) {
            return;
        }

        Colibri.Common.Delay(0).then(() => {
            this.selected = row;
            row.container.scrollIntoView({block: 'center', behavior: 'smooth'});
        });
    }


    /**
     * Render bounded to component data
     * @protected
     * @param {*} data 
     * @param {String} path 
     * @private
     */
    __renderBoundedValues(data, path) {
        if(!data) {
            return;
        }
        else if(Object.isObject(data)) {
            return;
        }
        
        this.rows.title = '';
        
        let found = [];
        data.forEach((d) => {
            found.push('data' + d.name);
            let row = this.FindRow('data' + d.name);
            if(!row) {
                row = this.rows.Add('data' + d.name, {});
            }

            const type = d.type?.value ?? d.type;
            const light = d.light ?? d.value ?? '';
            const dark = d.dark ?? light;
            row.Cell('light').viewer = this._getValueViewer(type, light);
            row.Cell('dark').viewer = this._getValueViewer(type, dark);
            row.value = { ...d, type, light, dark };

        });

        this.ForEveryRow((name, row) => {
            if(found.indexOf(name) === -1) {
                row.Dispose();
            }
        })

    }

}