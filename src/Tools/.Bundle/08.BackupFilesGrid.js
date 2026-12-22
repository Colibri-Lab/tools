/**
 * Grid of system snapshot archives
 * @class
 * @extends Colibri.UI.Grid
 * @memberof App.Modules.Tools
 */
App.Modules.Tools.BackupFilesGrid = class extends Colibri.UI.Grid {

	/**
	 * Creates an instance of BackupFilesGrid.
	 * @param {string} name - The name of the component
	 * @param {Colibri.UI.Container} container - The container to which the component belongs
	 * @constructor
	 */
	constructor(name, container) {
		super(name, container);
		this.AddClass('app-backup-files-grid-component');
	}

	/**
	 * Converts an archive name to a row key
	 * @private
	 * @ignore
	 * @param {string} name Archive file name
	 * @returns {string}
	 */
	_rowKey(name) {
		return 'data' + String(name).replace(/[^\w]/g, '_');
	}

	/**
	 * Synchronizes the archive rows with the store data by key, keeping the newest first
	 * @protected
	 * @param {Array|null} data Archives list
	 * @param {String} path Store path
	 */
	__renderBoundedValues(data, path) {

		if (!Array.isArray(data)) {
			return;
		}

		this.rows.title = '';

		if (data.length === 0) {
			this.ClearAllRows(false);
			return;
		}

		let found = [];
		data.forEach((d, index) => {
			const key = this._rowKey(d.name);
			found.push(key);
			let row = this.FindRow(key);
			if (!row) {
				row = this.rows.Add(key, d);
			}
			else if (JSON.stringify(row.value) !== JSON.stringify(d)) {
				row.value = d;
			}
			// the Rows container starts with a title row, so data rows are shifted by one
			if (row && row.parent && row.parent.indexOf(row.name) !== index + 1) {
				row.parent.MoveChild(row, row.parent.indexOf(row.name), index + 1);
			}
		});
		this.DeleteAllExcept(found);
	}

}
