/**
 * Settings tree component
 * @class
 * @extends Colibri.UI.Tree
 * @memberof App.Modules.Tools
 */
App.Modules.Tools.SettingsTree = class extends Colibri.UI.Tree {
    
    /**
     * Creates an instance of SettingsTree.
     * @param {string} name - The name of the component
     * @param {Colibri.UI.Container} container - The container to which the component belongs
     * @constructor
     */
    constructor(name, container) {
        super(name, container);
        this.AddClass('app-settings-tree-component');

        this.expandOnClick = true;
        this.hasSearchBox = true;
        this.searchFilterCallback = (node, term) => {
            const text = node.tag?.name ?? (node.name.indexOf('group-') === 0 ? node.name.substring(6) : '');
            return text.toLowerCase().indexOf(term.toLowerCase()) !== -1;
        };
        
    }
 

    /**
     * Name of the tree node that groups settings without a module prefix
     * @const {String}
     */
    static GeneralGroup = 'general';

    /**
     * Splits a setting name into its module prefix and the rest of the name
     * @public
     * @static
     * @param {string} name - The full setting name
     * @returns {{key: string, separator: string, title: string}} - The group key, separator and short title
     */
    static SplitName(name) {
        const match = (name || '').match(/^([^-.]+)([-.])(.+)$/);
        if(!match) {
            return {key: App.Modules.Tools.SettingsTree.GeneralGroup, separator: '', title: name || ''};
        }
        return {key: match[1], separator: match[2], title: match[3]};
    }

    /**
     * Render bounded to component data
     * @protected
     * @param {*} data 
     * @param {String} path 
     * @ignore
     */
    __renderBoundedValues(data, path) {
        if(!data) {
            this.nodes.Clear();
            return;
        }

        if(Object.isObject(data)) {
            data = Object.values(data);
        }

        if(data.length == 0) {
            this.nodes.Clear();
        }

        let rootNode = this.FindNode('root');
        if(!rootNode) {
            rootNode = this.nodes.Add('root');
        }
        rootNode.text = '#{tools-settings-tree-root}';
        rootNode.isLeaf = false;
        rootNode.icon = App.Modules.Tools.Icons.SettingsRootIcon;
        rootNode.AddClass('app-modules-tools-settingstree-root-node');
        rootNode.tag = null;
        rootNode.Expand();

        const general = App.Modules.Tools.SettingsTree.GeneralGroup;
        const groups = {};
        data.forEach((setting) => {
            const parts = App.Modules.Tools.SettingsTree.SplitName(setting.name);
            if(!groups[parts.key]) {
                groups[parts.key] = [];
            }
            groups[parts.key].push({setting: setting, title: parts.title});
        });

        const keys = Object.keys(groups).sort((a, b) => {
            if(a === general) {
                return -1;
            }
            if(b === general) {
                return 1;
            }
            return a.localeCompare(b);
        });

        const found = [];
        keys.forEach((key, groupIndex) => {
            const groupNode = this._ensureGroupNode(rootNode, key, groups[key].length, groupIndex);
            found.push(groupNode.name);

            groups[key].sort((a, b) => a.title.localeCompare(b.title));
            groups[key].forEach((item, index) => {
                const setting = item.setting;
                const nodeName = 'setting-' + setting.id;

                let newNode = this.FindNode(nodeName);
                if(newNode && newNode.parentNode !== groupNode) {
                    newNode.Dispose();
                    newNode = null;
                }
                if(!newNode) {
                    newNode = groupNode.nodes.Add(nodeName, index);
                }
                newNode.text = item.title;
                newNode.isLeaf = true;
                newNode.icon = Tools.TypeIcon(setting.type.value);
                newNode.tag = setting;
                newNode.editable = true;
                newNode.AddClass('app-modules-tools-settingstree-setting-node');

                found.push(nodeName);
            });
        });

        this._removeUnexistent(found);

    }

    /**
     * Finds or creates the folder node of a settings group
     * @private
     * @param {Colibri.UI.TreeNode} rootNode - The root node of the tree
     * @param {string} key - The group key (module prefix)
     * @param {number} count - The number of settings in the group
     * @param {number} index - The position of the group under the root node
     * @returns {Colibri.UI.TreeNode} - The group node
     * @ignore
     */
    _ensureGroupNode(rootNode, key, count, index) {
        const nodeName = 'group-' + key;
        let groupNode = this.FindNode(nodeName);
        if(!groupNode) {
            groupNode = rootNode.nodes.Add(nodeName, index);
        }
        const title = key === App.Modules.Tools.SettingsTree.GeneralGroup ? '#{tools-settings-tree-general}' : key;
        groupNode.text = title + '<span class="app-modules-tools-settingstree-group-count">' + count + '</span>';
        groupNode.isLeaf = false;
        groupNode.icon = App.Modules.Tools.Icons.FolderIcon;
        groupNode.tag = null;
        groupNode.AddClass('app-modules-tools-settingstree-group-node');
        return groupNode;
    }

    /**
     * Removes nodes that do not exist in the provided list of found node names
     * @private
     * @param {Array<string>} found - The list of found node names
     * @ignore
     */
    _removeUnexistent(found) {
        Array.from(this.allNodes).forEach((node) => {
            if(node.name === 'root' || node.tag?.new) {
                return true;
            }
            if(found.indexOf(node.name) === -1) {
                node.Dispose();
            }
        });
    }

    /**
     * Returns the module prefix of a group node, or null when the node is not a module group
     * @public
     * @param {Colibri.UI.TreeNode} node - The tree node
     * @returns {string|null} - The group key
     */
    GroupKey(node) {
        if(!node || !node.name || node.name.indexOf('group-') !== 0) {
            return null;
        }
        const key = node.name.substring(6);
        return key === App.Modules.Tools.SettingsTree.GeneralGroup ? null : key;
    }

    /**
     * Builds the full setting name from a short name edited inside a group
     * @public
     * @param {Colibri.UI.TreeNode} node - The edited setting node
     * @param {string} value - The edited short name
     * @returns {string} - The full setting name including the module prefix
     */
    ComposeName(node, value) {
        const parts = App.Modules.Tools.SettingsTree.SplitName(node.tag?.name);
        if(parts.key === App.Modules.Tools.SettingsTree.GeneralGroup) {
            return value;
        }
        return parts.key + parts.separator + value;
    }

    /**
     * Adds a new node to the settings tree
     * @param {string} title - The title of the new node
     * @param {object} type - The type object containing icon information
     * @param {object} tag - The tag data to associate with the new node
     * @param {Colibri.UI.TreeNode|null} parentNode - The node to add the new node to, the root node by default
     * @returns {Colibri.UI.TreeNode} - The newly added tree node
     * @public
     */
    AddNew(title, type, tag, parentNode = null) {
        const parent = parentNode ?? this.FindNode('root');
        parent.Expand();
        const node = parent.nodes.Add('new', 0);
        node.text = title;
        node.isLeaf = true;
        node.icon = eval(type.icon);
        node.tag = tag;
        return node;
    }
    
}