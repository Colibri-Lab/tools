/**
 * Backups grid component
 * @class
 * @extends Colibri.UI.Grid
 * @memberof App.Modules.Tools
 */
App.Modules.Tools.BackupsGrid = class extends Colibri.UI.Grid {

    /**
     * Creates an instance of BackupsGrid.
     * @param {string} name - The name of the component
     * @param {Colibri.UI.Container} container - The container to which the component belongs
     * @constructor
     */
    constructor(name, container) {
        super(name, container);
        this.AddClass('app-backups-grid-component');
    } 

    /**
     * Synchronizes the schedule rows with the store data by key
     * @protected
     * @param {Array|null} data Schedules list
     * @param {String} path Store path
     */
    __renderBoundedValues(data, path) {

        if(!Array.isArray(data)) {
            return;
        }

        this.rows.title = '';

        if(data.length === 0) {
            this.ClearAllRows(false);
            return;
        }

        let found = [];
        data.forEach((d) => {
            const key = 'data' + d.id;
            found.push(key);
            let row = this.FindRow(key);
            if(!row) {
                this.rows.Add(key, d);
            }
            else if(JSON.stringify(row.value) !== JSON.stringify(d)) {
                row.value = d;
            }
        });
        this.DeleteAllExcept(found);
    }

}
