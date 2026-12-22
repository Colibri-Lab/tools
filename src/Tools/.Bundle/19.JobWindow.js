/**
 * Window showing details of a finished queue job: payload, result or exception
 * @class
 * @extends Colibri.UI.Window
 * @memberof App.Modules.Tools
 */
App.Modules.Tools.JobWindow = class extends Colibri.UI.Window {
    
    /**
     * @constructor
     * @param {string} name name of component
     * @param {Element|Colibri.UI.component} container container of component
     */
    constructor(name, container) {
        super(name, container, Colibri.UI.Templates['App.Modules.Tools.JobWindow'], '#{tools-jobwindow-title}', 900);
        this.AddClass('app-modules-tools-jobwindow');

        /**
         * Job details viewer
         * @type {Colibri.UI.FieldsViewer}
         * @private
         * @ignore
         */
        this._details = this.Children('details');

        /**
         * Close button
         * @type {Colibri.UI.SimpleButton}
         * @private
         * @ignore
         */
        this._close = this.Children('close');

        this._close.AddHandler('Clicked', this.__closeClicked, false, this);
    }

    /**
     * Job row from the queue success or error storage
     * @type {Object}
     */
    get value() {
        return this._value;
    }
    /**
     * Job row from the queue success or error storage
     * @type {Object}
     */
    set value(value) {
        this._value = this._convertProperty('Object', value);
        this._showValue();
    }
    /**
     * @ignore
     * @private
     */
    _showValue() {
        const job = this._value || {};
        const exception = this._parseJson(job.exception);
        const details = {
            id: job.id,
            datecreated: job.datecreated,
            queue: job.queue,
            class: job.class,
            payload_class: job.payload_class,
            payload: this._formatJson(job.payload),
            result: this._formatJson(job.result)
        };

        if(exception && typeof exception === 'object') {
            details.message = this._escape(exception.message);
            details.location = exception.file ? exception.file + ':' + exception.line : null;
            details.code = exception.code;
            details.trace = this._formatTrace(exception.trace);
        } else if(exception) {
            details.message = this._escape(exception);
        }

        this.title = '#{tools-jobwindow-title} #' + (job.id ?? '');
        this._details.value = details;
    }

    /**
     * Parses a JSON column value; returns the source value when it is not a JSON string
     * @private
     * @ignore
     * @param {*} value column value
     * @returns {*}
     */
    _parseJson(value) {
        if(typeof value !== 'string') {
            return value;
        }
        try {
            return JSON.parse(value);
        } catch(e) {
            return value;
        }
    }

    /**
     * Formats a JSON column value as indented, HTML-escaped text
     * @private
     * @ignore
     * @param {*} value column value
     * @returns {string|null}
     */
    _formatJson(value) {
        const parsed = this._parseJson(value);
        if(parsed === undefined || parsed === null || parsed === '') {
            return null;
        }
        if(typeof parsed === 'string') {
            return this._escape(parsed);
        }
        return this._escape(JSON.stringify(parsed, null, 2));
    }

    /**
     * Formats an exception trace as PHP-like stack lines
     * @private
     * @ignore
     * @param {Array|null} trace exception trace frames
     * @returns {string|null}
     */
    _formatTrace(trace) {
        if(!Array.isArray(trace) || trace.length === 0) {
            return null;
        }
        const lines = trace.map((frame, index) => {
            const place = frame.file ? frame.file + '(' + frame.line + ')' : '[internal function]';
            const call = (frame.class || '') + (frame.type || '') + (frame.function || '') + '()';
            return '#' + index + ' ' + place + ': ' + call;
        });
        return this._escape(lines.join('\n'));
    }

    /**
     * Escapes text for viewers that render HTML
     * @private
     * @ignore
     * @param {*} value text value
     * @returns {string|null}
     */
    _escape(value) {
        if(value === undefined || value === null || value === '') {
            return null;
        }
        return String(value).encodeHTML();
    }

    /**
     * @ignore
     * @private
     * @param {Colibri.Events.Event} event event object
     * @param {*} args event arguments
     */
    __closeClicked(event, args) {
        this.Hide();
    }

}
