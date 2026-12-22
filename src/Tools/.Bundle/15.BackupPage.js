/**
 * System snapshots page: archives with manual runs and restore, and run schedules
 * @class
 * @extends Colibri.UI.Component
 * @memberof App.Modules.Tools
 */
App.Modules.Tools.BackupPage = class extends Colibri.UI.Component {

    /**
     * Creates an instance of BackupPage.
     * @param {string} name - The name of the component
     * @param {Colibri.UI.Container} container - The container to which the component belongs
     * @constructor
     */
    constructor(name, container) {
        super(name, container, Colibri.UI.Templates['App.Modules.Tools.BackupPage']);

        this.AddClass('app-backup-page-component');

        /**
         * Button that queues a snapshot right now
         * @type {Colibri.UI.SuccessButton}
         * @private
         */
        this._run = this.Children('split/files-pane/head/run');
        /**
         * Grid of snapshot archives
         * @type {App.Modules.Tools.BackupFilesGrid}
         * @private
         */
        this._files = this.Children('split/files-pane/files');
        /**
         * Button that opens the new schedule form
         * @type {Colibri.UI.SimpleButton}
         * @private
         */
        this._create = this.Children('split/schedules-pane/head/create');
        /**
         * Grid of snapshot schedules
         * @type {App.Modules.Tools.BackupsGrid}
         * @private
         */
        this._backups = this.Children('split/schedules-pane/backups');

        this._run.AddHandler('Clicked', this.__runButtonClicked, false, this);
        this._create.AddHandler('Clicked', this.__createButtonClicked, false, this);
        this._files.AddHandler('ContextMenuIconClicked', this.__renderFilesContextMenu, false, this);
        this._files.AddHandler('ContextMenuItemClicked', this.__clickOnFilesContextMenu, false, this);
        this._backups.AddHandler('DoubleClicked', this.__doubleClickedOnData, false, this);
        this._backups.AddHandler('ContextMenuIconClicked', this.__renderDataContextMenu, false, this);
        this._backups.AddHandler('ContextMenuItemClicked', this.__clickOnDataContextMenu, false, this);
    }

    /**
     * Opens the schedule form
     * @param {object|null} data Schedule to edit, or null to create a new one
     * @private
     * @ignore
     */
    _showCreateEditWindow(data = null) {

        const title = data ? '#{tools-backups-windowtitle-editbackup}' : '#{tools-backups-windowtitle-newbackup}';

        Manage.FormWindow.Show(title, 1024, 'app.manage.storages(name=backups,module=tools)', data ? data : {}, '', {}, (dta) => {
            Tools.SaveBackup(dta).then(() => {
                Manage.FormWindow.Hide();
            });
        }, () => {
            Manage.FormWindow.Hide();
        });

    }

    /**
     * Shows a context menu at the clicked point or next to the menu button
     * @param {object} args Context menu event arguments
     * @param {Array} contextmenu Menu entries
     * @private
     * @ignore
     */
    _showContextMenu(args, contextmenu) {
        args.item.contextmenu = contextmenu;
        args.item.ShowContextMenu(args.isContextMenuEvent ? [Colibri.UI.ContextMenu.LB, Colibri.UI.ContextMenu.LT] : [Colibri.UI.ContextMenu.RB, Colibri.UI.ContextMenu.RT], '', args.isContextMenuEvent ? { left: args.domEvent.clientX, top: args.domEvent.clientY } : null);
    }

    /**
     * @private
     * @param {Colibri.Events.Event} event event object
     * @param {*} args event arguments
     * @ignore
     */
    __runButtonClicked(event, args) {
        this._run.enabled = false;
        Tools.RunBackup().then(() => {
            App.Notices.Add(new Colibri.UI.Notice('#{tools-backups-run-queued}', Colibri.UI.Notice.Success));
        }).finally(() => {
            this._run.enabled = true;
        });
    }

    /**
     * @private
     * @param {Colibri.Events.Event} event event object
     * @param {*} args event arguments
     * @ignore
     */
    __createButtonClicked(event, args) {
        this._showCreateEditWindow();
    }

    /**
     * @private
     * @param {Colibri.Events.Event} event event object
     * @param {*} args event arguments
     * @ignore
     */
    __renderFilesContextMenu(event, args) {
        this._showContextMenu(args, [
            { name: 'download-file', title: '#{tools-backups-files-download}', icon: Colibri.UI.ContextMenuDownloadIcon },
            { name: 'restore-file', title: '#{tools-backups-files-restore}', icon: Colibri.UI.ContextMenuRestoreIcon },
            { name: 'remove-file', title: '#{tools-backups-files-delete}', icon: Colibri.UI.ContextMenuRemoveIcon }
        ]);
    }

    /**
     * @private
     * @param {Colibri.Events.Event} event event object
     * @param {*} args event arguments
     * @ignore
     */
    __clickOnFilesContextMenu(event, args) {
        const menuData = args.menuData;
        const file = args?.item?.value;
        if (!menuData || !file) {
            return false;
        }

        if (menuData.name == 'download-file') {
            Tools.DownloadBackupFile(file.name);
        }
        else if (menuData.name == 'restore-file') {
            App.Confirm.Show('#{tools-backups-files-restore-title}', '#{tools-backups-files-restore-message}'.replaceAll('%s', file.name), '#{tools-backups-files-restore-confirm}').then(() => {
                Tools.RestoreBackupFile(file.name).then(() => {
                    App.Notices.Add(new Colibri.UI.Notice('#{tools-backups-restore-queued}', Colibri.UI.Notice.Success));
                });
            });
        }
        else if (menuData.name == 'remove-file') {
            App.Confirm.Show('#{tools-backups-files-delete-title}', '#{tools-backups-files-delete-message}'.replaceAll('%s', file.name), '#{tools-backups-deletedata1message-delete}').then(() => {
                Tools.DeleteBackupFile(file.name);
            });
        }
    }

    /**
     * @private
     * @param {Colibri.Events.Event} event event object
     * @param {*} args event arguments
     * @ignore
     */
    __renderDataContextMenu(event, args) {
        this._showContextMenu(args, [
            { name: 'run-backup', title: '#{tools-backups-contextmenu-run}', icon: Colibri.UI.PlusIcon },
            { name: 'edit-backup', title: '#{tools-backups-contextmenu-edit}', icon: Colibri.UI.ContextMenuEditIcon },
            { name: 'remove-backup', title: '#{tools-backups-contextmenu-delete}', icon: Colibri.UI.ContextMenuRemoveIcon }
        ]);
    }

    /**
     * @private
     * @param {Colibri.Events.Event} event event object
     * @param {*} args event arguments
     * @ignore
     */
    __clickOnDataContextMenu(event, args) {
        const item = args?.item;
        const menuData = args.menuData;
        if (!menuData || !item) {
            return false;
        }

        if (menuData.name == 'run-backup') {
            Tools.RunBackup(item.value.id).then(() => {
                App.Notices.Add(new Colibri.UI.Notice('#{tools-backups-run-queued}', Colibri.UI.Notice.Success));
            });
        }
        else if (menuData.name == 'edit-backup') {
            this._showCreateEditWindow(item.value);
        }
        else if (menuData.name == 'remove-backup') {
            App.Confirm.Show('#{tools-backups-deletedata1}', '#{tools-backups-deletedata1message}', '#{tools-backups-deletedata1message-delete}').then(() => {
                Tools.DeleteBackup(item.value.id);
            });
        }
    }

    /**
     * @private
     * @param {Colibri.Events.Event} event event object
     * @param {*} args event arguments
     * @ignore
     */
    __doubleClickedOnData(event, args) {
        const data = this._backups.selected?.value;
        if (data) {
            this._showCreateEditWindow(data);
        }
    }

}
