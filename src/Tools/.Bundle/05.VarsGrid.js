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
            const lightViewer = type === 'color' && !String(light).startsWith('var(')
                ? Colibri.UI.ColorViewer
                : null;
            const darkViewer = type === 'color' && !String(dark).startsWith('var(')
                ? Colibri.UI.ColorViewer
                : null;

            row.Cell('light').viewer = lightViewer;
            row.Cell('dark').viewer = darkViewer;
            row.value = { ...d, type, light, dark };

        });

        this.ForEveryRow((name, row) => {
            if(found.indexOf(name) === -1) {
                row.Dispose();
            }
        })

    }

}