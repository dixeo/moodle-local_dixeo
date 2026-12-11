// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Course settings modal: the Dixeo switch, and the File Sync and Tutor tabs of one course.
 *
 * The File Sync status line opens the course's file list in the same modal. Back to settings returns,
 * with unsaved changes kept. For an existing course the modal saves through local_dixeo_save_course_settings.
 * For a course being created it hands its values to the course form, which saves them with the course.
 *
 * @module     local_dixeo/course_settings
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define([
    'core/fragment',
    'core/modal',
    'core/templates',
    'core/toast',
    'core/str',
    'core/user_date',
    'local_dixeo/dialog',
    'local_dixeo/network',
    'local_dixeo/setting_controls',
], function(Fragment, Modal, Templates, Toast, Str, UserDate, Dialog, Network, Controls) {

    const getString = Str.get_string;
    const getStrings = Str.get_strings;
    const addToast = Toast.add;
    const {confirm, style} = Dialog;
    const ROW = Controls.SELECTORS;
    const {bindControls, refreshRows, renderedValueOf, syncMulti, valueOf} = Controls;

    const SELECTORS = {
        root: '[data-region="local_dixeo-course-settings"]',
        master: '[data-dixeo-setting="local_dixeo__enabled"]',
        filesync: '[data-dixeo-setting="local_dixeo__filesync_enabled"]',
        tab: '[data-action="local_dixeo-cm-tab"]',
        panel: '[data-region="local_dixeo-cm-panel"]',
        dot: '[data-region="local_dixeo-cm-dot"]',
        status: '[data-region="local_dixeo-cm-status"]',
        statusicon: '[data-region="local_dixeo-cm-status-icon"]',
        statustext: '[data-region="local_dixeo-cm-status-text"]',
        filesopen: '[data-action="local_dixeo-cm-files"]',
        files: '[data-region="local_dixeo-cm-files"]',
        back: '[data-action="local_dixeo-cm-back"]',
        syncnow: '[data-action="local_dixeo-cm-syncnow"]',
        deleterow: '[data-region="local_dixeo-cm-delete"]',
        deletelink: '[data-action="local_dixeo-cm-delete"]',
        count: '[data-region="local_dixeo-cm-count"]',
        save: '[data-action="local_dixeo-cm-save"]',
        cancel: '[data-action="local_dixeo-cm-cancel"]',
        declined: '[data-region="local_dixeo-cm-declined"]',
    };

    /** Seconds between status reads while files are being sent. */
    const POLL_SECONDS = 5;

    /** Status icons, by state. */
    const ICONS = {
        error: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">' +
            '<circle cx="12" cy="12" r="10"></circle><path d="M12 8v4"></path><path d="M12 16h.01"></path></svg>',
        syncing: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">' +
            '<path d="M21 12a9 9 0 0 1-15 6.7L3 16"></path><path d="M3 12a9 9 0 0 1 15-6.7L21 8"></path>' +
            '<path d="M3 21v-5h5"></path><path d="M21 3v5h-5"></path></svg>',
        ok: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6">' +
            '<path d="M20 6 9 17l-5-5"></path></svg>',
    };

    /**
     * Call one web service through the network module.
     *
     * @param {string} methodname
     * @param {Object} args
     * @param {number} timeout Network.TIMEOUT_STATUS_MS for reads, Network.TIMEOUT_ACTION_MS for writes.
     * @returns {Promise}
     */
    const call = (methodname, args, timeout) => Network.call({methodname, args}, {timeout});

    /** Reports unexpected failures in the core alert dialog. */
    const errors = Network.forComponent({component: 'local_dixeo'});

    /**
     * Counts of the course's files by group: synced, syncing, errors (error, retry) and ignored (every other reason).
     *
     * @param {Object} status Result of local_dixeo_get_file_sync_status.
     * @returns {{synced: number, syncing: number, errors: number, ignored: number}}
     */
    const countFiles = (status) => {
        const counts = {synced: 0, syncing: 0, errors: 0, ignored: 0};
        (status.files || []).forEach((file) => {
            if (file.state === 'synced') {
                counts.synced++;
            } else if (file.state === 'syncing') {
                counts.syncing++;
            } else if (file.reason === 'error' || file.reason === 'retry') {
                counts.errors++;
            } else {
                counts.ignored++;
            }
        });
        return counts;
    };

    /**
     * Group of one file in the file list.
     *
     * @param {Object} file Entry of the sync status files.
     * @returns {string} errors, syncing, ignored or synced.
     */
    const groupOf = (file) => {
        if (file.state === 'synced' || file.state === 'syncing') {
            return file.state;
        }
        return file.reason === 'error' || file.reason === 'retry' ? 'errors' : 'ignored';
    };

    /**
     * Full reason text of a file left out, as the sync status page words it. The API error text is never shown.
     *
     * @param {Object} file Entry of the sync status files.
     * @param {Object} strings Reason strings by key.
     * @returns {string}
     */
    const reasonOf = (file, strings) => {
        switch (file.reason) {
            case 'toolarge':
                return strings.filesync_file_too_large;
            case 'unsupported':
                return strings.filesync_file_unsupported;
            case 'empty':
                return strings.filesync_file_empty;
            case 'notext':
                return /\.pdf$/i.test(String(file.filename || ''))
                    ? strings.filesync_file_notext_pdf
                    : strings.filesync_file_notext;
            case 'unmanaged':
                return strings.filesync_file_unmanaged;
            case 'retry':
                return strings.filesync_file_retry;
            default:
                return strings.filesync_file_error;
        }
    };

    /** Groups of the file list, in their order, with the string keys of their heading and of each file's state. */
    const GROUPS = [
        {key: 'errors', heading: 'coursesettings_files_errors', state: 'coursesettings_file_error', flag: 'error'},
        {key: 'syncing', heading: 'coursesettings_files_syncing', state: 'coursesettings_file_syncing', flag: 'syncing'},
        {key: 'ignored', heading: 'coursesettings_files_ignored', state: 'coursesettings_file_ignored', flag: 'ignored'},
        {key: 'synced', heading: 'coursesettings_files_synced', state: 'coursesettings_file_synced', flag: 'synced'},
    ];

    /** Reason strings of files left out. */
    const REASONS = ['filesync_file_empty', 'filesync_file_error', 'filesync_file_notext', 'filesync_file_notext_pdf',
        'filesync_file_retry', 'filesync_file_too_large', 'filesync_file_unmanaged', 'filesync_file_unsupported'];

    /**
     * Template context of the file list: the groups that have files, errors first.
     *
     * @param {Object} status Result of local_dixeo_get_file_sync_status.
     * @returns {Promise<Object>}
     */
    const filesContext = async(status) => {
        const byGroup = {errors: [], syncing: [], ignored: [], synced: []};
        (status.files || []).forEach((file) => byGroup[groupOf(file)].push(file));
        const shown = GROUPS.filter((group) => byGroup[group.key].length);
        const keys = REASONS.map((key) => ({key, component: 'local_dixeo'}))
            .concat(shown.map((group) => ({key: group.heading, component: 'local_dixeo', param: byGroup[group.key].length})))
            .concat(shown.map((group) => ({key: group.state, component: 'local_dixeo'})));
        const values = await getStrings(keys);
        const strings = Object.fromEntries(REASONS.map((key, index) => [key, values[index]]));
        const headings = values.slice(REASONS.length, REASONS.length + shown.length);
        const states = values.slice(REASONS.length + shown.length);
        return {
            groups: shown.map((group, index) => ({
                label: headings[index],
                files: byGroup[group.key].map((file) => {
                    const filename = String(file.filename || '');
                    const dot = filename.lastIndexOf('.');
                    return {
                        filename,
                        ext: dot > 0 ? filename.slice(dot + 1, dot + 5).toUpperCase() : '',
                        why: group.key === 'errors' || group.key === 'ignored' ? reasonOf(file, strings) : '',
                        statelabel: states[index],
                        [group.flag]: true,
                    };
                }),
            })),
        };
    };

    /**
     * The File Sync status line, the Sync now button and the delete link.
     *
     * @param {HTMLElement} root Modal body.
     * @param {Object} status Result of local_dixeo_get_file_sync_status.
     * @param {Function} current Whether this status is still the latest one; a superseded status paints nothing more.
     * @returns {Promise<string|null>} The status line as text, empty when the course has no files, null when superseded.
     */
    const paintStatus = async(root, status, current) => {
        const box = root.querySelector(SELECTORS.status);
        if (!box) {
            return '';
        }
        const counts = countFiles(status);
        const total = counts.synced + counts.syncing + counts.errors + counts.ignored;
        const deleterow = root.querySelector(SELECTORS.deleterow);
        if (deleterow) {
            deleterow.hidden = counts.synced === 0;
        }
        if (total === 0) {
            box.hidden = true;
            return '';
        }
        const requests = [{key: 'coursesettings_status_synced', component: 'local_dixeo', param: counts.synced}];
        if (counts.syncing) {
            requests.push({key: 'coursesettings_status_syncing', component: 'local_dixeo', param: counts.syncing});
        }
        if (counts.errors) {
            requests.push({key: counts.errors === 1 ? 'coursesettings_status_error' : 'coursesettings_status_errors',
                component: 'local_dixeo', param: counts.errors});
        }
        if (counts.ignored) {
            requests.push({key: 'coursesettings_status_ignored', component: 'local_dixeo', param: counts.ignored});
        }
        if (status.lastsynccompleted) {
            const format = await getString('strftimedatetimeshort', 'core_langconfig');
            const [date] = await UserDate.get([{timestamp: status.lastsynccompleted, format}]);
            requests.push({key: 'coursesettings_status_last', component: 'local_dixeo', param: date});
        }
        const parts = await getStrings(requests);
        if (!current()) {
            return null;
        }
        const text = box.querySelector(SELECTORS.statustext);
        // The count of synced files opens the file list.
        const first = document.createElement('a');
        first.href = '#';
        first.className = 'ldx-cm-fileslink';
        first.dataset.action = 'local_dixeo-cm-files';
        first.textContent = parts[0];
        const rest = document.createElement('span');
        rest.className = 'ldx-cm-status-rest';
        rest.textContent = parts.slice(1).map((part) => ' · ' + part).join('');
        text.replaceChildren(first, rest);
        let state = 'ok';
        if (counts.errors) {
            state = 'error';
        } else if (counts.syncing || status.status === 'syncing') {
            state = 'syncing';
        }
        const icon = box.querySelector(SELECTORS.statusicon);
        icon.className = 'ldx-cm-status-icon ldx-cm-status-icon--' + state;
        icon.innerHTML = ICONS[state];
        box.hidden = false;
        return parts.join(' · ');
    };

    /**
     * Setting key of an input, as component/key.
     *
     * @param {HTMLElement} input A setting input.
     * @returns {string}
     */
    const keyOf = (input) => (input.dataset.dixeoSetting || '').replace('__', '/');

    /**
     * Make a value the input's starting value, so it counts as unchanged and Undo returns to it.
     *
     * @param {HTMLInputElement|HTMLSelectElement|HTMLTextAreaElement} input A setting input.
     * @param {string} value The value.
     */
    const setStartingValue = (input, value) => {
        if (input.type === 'checkbox') {
            input.defaultChecked = value === '1';
            input.checked = value === '1';
        } else if (input.tagName === 'SELECT') {
            const chosen = new Set(input.multiple ? value.split(',').filter((item) => item !== '') : [value]);
            [...input.options].forEach((option) => {
                option.defaultSelected = chosen.has(option.value);
                option.selected = chosen.has(option.value);
            });
        } else {
            input.defaultValue = value;
            input.value = value;
        }
    };

    /**
     * Open the modal for one course.
     *
     * @param {Object} options
     * @param {number} options.contextid Course context id, or the category context id of a course being created.
     * @param {number} options.courseid Course id, or 0 for a course being created.
     * @param {string} options.coursename Course name shown under the title.
     * @param {string} options.tab Tab to show first: filesync or tutor.
     * @param {boolean} options.reload Reload the page after a save; off inside a form, which would lose its edits.
     * @param {boolean|null} [options.formenabled] The new-course form's "Enable Dixeo" switch.
     *     It replaces the modal's own switch, and is saved with the form, not here.
     * @param {Object|null} [options.values] Values already chosen for a new course, keyed by component/key.
     * @param {Function|null} [options.onsave] New course: called with the chosen values, keyed by component/key,
     *     the Dixeo switch, and the component/key list of the settings that saving turns Off for this user.
     * @param {Function|null} [options.onsaved] Existing course, without reload: called with the save result.
     * @returns {Promise}
     */
    const open = async({contextid, courseid, coursename, tab, reload, formenabled = null, values = null,
            onsave = null, onsaved = null}) => {
        const title = await getString('coursesettings_title', 'local_dixeo');
        const modal = await Modal.create({
            title,
            body: Fragment.loadFragment('local_dixeo', 'course_settings', contextid, {tab: tab || ''}),
            footer: Templates.render('local_dixeo/course_settings_footer', {}),
            large: true,
            removeOnClose: true,
        });
        const element = modal.getRoot()[0];
        style(modal);
        element.querySelector('.modal-dialog').classList.add('modal-dialog-scrollable', 'ldx-cm-dialog');
        // Under the title: the course name, or the status line in the file list.
        const sub = document.createElement('span');
        sub.className = 'ldx-cm-course';
        sub.textContent = coursename || '';
        sub.hidden = !coursename;
        element.querySelector('.modal-title').after(sub);
        modal.show();
        await modal.getBodyPromise();
        await modal.getFooterPromise();

        const root = element.querySelector(SELECTORS.root);
        if (!root) {
            return;
        }
        const footer = element.querySelector('.modal-footer');
        const newcourse = root.dataset.newcourse === '1';
        // Opened from the new-course form, the Dixeo switch starts from the value the form keeps, and its new
        // value goes back to the form with the other values when the modal is saved.
        const formmaster = formenabled === null ? null : root.querySelector(SELECTORS.master);
        if (formmaster) {
            formmaster.checked = formenabled;
            formmaster.defaultChecked = formenabled;
        }
        const all = [...root.querySelectorAll(ROW.setting)];
        const inputs = all.filter((input) => !input.disabled);
        // The values a new course starts with, for every row, including the ones this user may not change;
        // values chosen earlier for it become the starting values.
        const defaults = new Map(all.map((input) => [input, renderedValueOf(input)]));
        // A disabled switch is never saved, so its stored value counts, not what it shows.
        const isOn = (input) => (input.disabled ? defaults.get(input) === '1' : input.checked);
        if (newcourse && values) {
            inputs.forEach((input) => {
                const key = keyOf(input);
                if (Object.prototype.hasOwnProperty.call(values, key)) {
                    setStartingValue(input, String(values[key]));
                }
            });
            root.querySelectorAll(ROW.multi).forEach(syncMulti);
        }
        const initial = new Map(inputs.map((input) => [input, renderedValueOf(input)]));
        const master = root.querySelector(SELECTORS.master);
        const changed = (input) => initial.has(input) && valueOf(input) !== initial.get(input);
        // With Dixeo off the tabs are hidden, and their changes are neither counted nor saved.
        const pending = () => inputs.filter(changed).filter((input) => !master || master.checked || input === master);

        // Sync now sends the saved File Sync state: it stays disabled while the switch is off, or on but not saved.
        let syncing = false;
        const paintSyncNow = () => {
            const button = root.querySelector(SELECTORS.syncnow);
            if (!button) {
                return;
            }
            const filesync = root.querySelector(SELECTORS.filesync);
            const on = Boolean(filesync?.checked) && initial.get(filesync) === '1';
            button.disabled = syncing || !on;
        };

        // Each declined text sits under its row, and shows while saving would turn that setting Off.
        root.querySelectorAll(SELECTORS.declined).forEach((text) => {
            const row = root.querySelector(`[data-dixeo-setting="${text.dataset.for}"]`)?.closest(ROW.row);
            if (row) {
                row.after(text);
            }
        });
        // A disabled File Sync switch that saving turns Off shows Off while its text shows.
        const paintDeclined = () => {
            root.querySelectorAll(SELECTORS.declined).forEach((text) => {
                const input = root.querySelector(`[data-dixeo-setting="${text.dataset.for}"]`);
                text.hidden = !(input && isOn(input) && declines(text.dataset.kind, input));
                if (input && input.disabled && text.dataset.kind === 'filesync') {
                    input.checked = text.hidden ? defaults.get(input) === '1' : false;
                }
            });
        };
        /**
         * Whether saving turns a setting that is On to Off, for a user who may not authorise it.
         *
         * @param {string} kind filesync, or block for a setting that needs a block.
         * @param {HTMLInputElement} input The setting's switch.
         * @returns {boolean}
         */
        const declines = (kind, input) => {
            if (newcourse) {
                // The creator's own choices are checked: Dixeo turned on against the default, or a changed row.
                const on = master ? master.checked : Boolean(formenabled);
                const choice = (on && root.dataset.enableddefault !== '1') || valueOf(input) !== defaults.get(input);
                return on && choice;
            }
            if (!master || !master.checked) {
                return false;
            }
            return kind === 'block' || initial.get(master) !== '1';
        };

        // The Dixeo switch title follows the switch: "Dixeo is enabled" or "Dixeo is Off".
        const paintMasterTitle = () => {
            const card = master ? master.closest('.ldx-cm-master') : null;
            const title = card ? card.querySelector('.ldx-row-title') : null;
            if (title) {
                title.textContent = master.checked ? card.dataset.titleon : card.dataset.titleoff;
            }
        };

        // Strings arrive asynchronously: only the latest refresh writes them.
        let refreshes = 0;
        const refresh = async() => {
            const token = ++refreshes;
            refreshRows(root, changed);
            paintSyncNow();
            paintDeclined();
            paintMasterTitle();
            const total = pending().length;
            footer.querySelector(SELECTORS.save).disabled = total === 0;
            const dots = [...root.querySelectorAll(SELECTORS.panel)].map((panel) => [
                root.querySelector(`${SELECTORS.tab}[data-tab="${panel.dataset.tab}"] ${SELECTORS.dot}`),
                [...panel.querySelectorAll(ROW.setting)].filter(changed).length,
            ]);
            const labels = await Promise.all(dots.map(([, count]) => (count === 1
                ? getString('coursesettings_tabchanges_one', 'local_dixeo')
                : getString('coursesettings_tabchanges_many', 'local_dixeo', count))));
            let text = '';
            if (total === 1) {
                text = await getString('sitesettings_pending_one', 'local_dixeo');
            } else if (total > 1) {
                text = await getString('sitesettings_pending_many', 'local_dixeo', total);
            }
            if (token !== refreshes) {
                return;
            }
            dots.forEach(([dot, count], index) => {
                dot.hidden = count === 0;
                dot.textContent = String(count);
                dot.setAttribute('aria-label', labels[index]);
            });
            footer.querySelector(SELECTORS.count).innerHTML = text;
        };

        // Turning Dixeo on while File Sync is on sends the course's files when saved: say so first. A user who
        // may not start File Sync is told that it stays off instead.
        const confirmMaster = async() => {
            const filesync = root.querySelector(SELECTORS.filesync);
            if (!master.checked || initial.get(master) === '1' || !filesync || !isOn(filesync)) {
                return;
            }
            const nosync = root.querySelector(`${SELECTORS.declined}[data-kind="filesync"]`) !== null;
            // A new course sends nothing when the modal is saved: its settings are applied when it is created.
            const bodykey = (nosync ? 'coursesettings_confirmon_nosync' : 'coursesettings_confirmon') + (newcourse ? '_new' : '');
            const titlekey = nosync ? 'coursesettings_confirmon_title_nosync' : 'coursesettings_confirmon_title';
            const [title, body, yes] = await getStrings([
                {key: titlekey, component: 'local_dixeo'},
                {key: bodykey, component: 'local_dixeo'},
                {key: 'coursesettings_confirmon_yes', component: 'local_dixeo'},
            ]);
            if (!await confirm({title, body, yes})) {
                master.checked = false;
                refresh();
            }
        };

        bindControls(root, (input) => {
            refresh();
            if (input === master) {
                confirmMaster();
            }
        });

        // Tabs: click, and the arrow keys between tabs.
        const tabs = [...root.querySelectorAll(SELECTORS.tab)];
        const select = (button) => {
            tabs.forEach((other) => {
                const current = other === button;
                other.setAttribute('aria-selected', current ? 'true' : 'false');
                other.tabIndex = current ? 0 : -1;
                root.querySelector(`${SELECTORS.panel}[data-tab="${other.dataset.tab}"]`).hidden = !current;
            });
        };
        root.addEventListener('click', (e) => {
            const button = e.target.closest(SELECTORS.tab);
            if (button) {
                select(button);
            }
        });
        root.addEventListener('keydown', (e) => {
            const button = e.target.closest(SELECTORS.tab);
            if (!button || (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight')) {
                return;
            }
            const next = tabs[(tabs.indexOf(button) + (e.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length];
            select(next);
            next.focus();
            e.preventDefault();
        });

        // File list: shown in place of the settings, which stay in the page with their changes.
        let lastStatus = null;
        let lastLine = '';
        const body = root.parentElement;
        const paintFiles = async() => {
            const {html, js} = await Templates.renderForPromise('local_dixeo/course_files', await filesContext(lastStatus));
            const current = body.querySelector(SELECTORS.files);
            if (current) {
                Templates.replaceNode(current, html, js);
            } else {
                Templates.appendNodeContents(body, html, js);
            }
            sub.textContent = lastLine;
            sub.hidden = !lastLine;
        };
        const filesShown = () => root.hidden;
        const showFiles = async() => {
            if (!lastStatus) {
                return;
            }
            root.hidden = true;
            modal.setTitle(getString('coursesettings_files_title', 'local_dixeo'));
            footer.classList.add('ldx-cm-footer--files');
            footer.querySelector(SELECTORS.back).hidden = false;
            await paintFiles();
            footer.querySelector(SELECTORS.back).focus();
        };
        const showSettings = () => {
            body.querySelector(SELECTORS.files)?.remove();
            root.hidden = false;
            modal.setTitle(title);
            sub.textContent = coursename || '';
            sub.hidden = !coursename;
            footer.classList.remove('ldx-cm-footer--files');
            footer.querySelector(SELECTORS.back).hidden = true;
            root.querySelector(SELECTORS.filesopen)?.focus();
        };
        footer.querySelector(SELECTORS.back).addEventListener('click', showSettings);

        // File Sync status. With the pill of this course on the page, the pill reads it and the modal shows each
        // result the pill announces. Without it, the modal reads it, and again every few seconds while files are sent.
        // Only the latest read paints and schedules the next one.
        const pill = document.getElementById('dixeo-sync-indicator');
        const usePill = Boolean(pill) && Number(pill.dataset.courseid) === Number(courseid);
        let timer = null;
        let reads = 0;
        const showStatus = async(status, token) => {
            const current = () => token === reads && root.isConnected;
            const line = await paintStatus(root, status, current);
            if (line === null || !current()) {
                return false;
            }
            lastStatus = status;
            lastLine = line;
            if (filesShown()) {
                await paintFiles();
            }
            return current();
        };
        const loadStatus = async() => {
            window.clearTimeout(timer);
            timer = null;
            const token = ++reads;
            if (!root.isConnected || !root.querySelector(SELECTORS.status)) {
                return;
            }
            if (usePill) {
                document.dispatchEvent(new CustomEvent('local_dixeo_syncstatus_request', {detail: {courseid}}));
                return;
            }
            try {
                const status = await call('local_dixeo_get_file_sync_status', {courseid}, Network.TIMEOUT_STATUS_MS);
                if (token !== reads) {
                    return;
                }
                const latest = await showStatus(status, token);
                if (latest && (status.status === 'syncing' || countFiles(status).syncing)) {
                    timer = window.setTimeout(loadStatus, POLL_SECONDS * 1000);
                }
            } catch (e) {
                if (token === reads) {
                    errors.exception(e);
                }
            }
        };
        const onPillStatus = (event) => {
            const status = event.detail || {};
            if (Number(status.courseid) !== Number(courseid) || !root.isConnected) {
                return;
            }
            showStatus(status, ++reads);
        };
        if (usePill) {
            document.addEventListener('local_dixeo_syncstatus_updated', onPillStatus);
        }
        loadStatus();

        root.addEventListener('click', async(e) => {
            if (e.target.closest(SELECTORS.filesopen)) {
                e.preventDefault();
                showFiles();
                return;
            }
            if (e.target.closest(SELECTORS.syncnow)) {
                syncing = true;
                paintSyncNow();
                try {
                    await call('local_dixeo_trigger_file_sync', {courseid}, Network.TIMEOUT_ACTION_MS);
                } catch (error) {
                    errors.exception(error);
                }
                syncing = false;
                paintSyncNow();
                loadStatus();
                return;
            }
            if (e.target.closest(SELECTORS.deletelink)) {
                // The text says File Sync is turned off only when it is on, saved or not.
                const filesync = root.querySelector(SELECTORS.filesync);
                const filesyncon = (filesync ? isOn(filesync) : false) || initial.get(filesync) === '1';
                const [title, body, yes] = await getStrings([
                    {key: 'coursesettings_delete_title', component: 'local_dixeo'},
                    {
                        key: filesyncon ? 'coursesettings_delete_confirm' : 'coursesettings_delete_confirm_off',
                        component: 'local_dixeo',
                    },
                    {key: 'coursesettings_delete_yes', component: 'local_dixeo'},
                ]);
                if (!await confirm({title, body, yes, danger: true})) {
                    return;
                }
                try {
                    await call('local_dixeo_set_file_sync_enabled', {courseid, enabled: false, removefiles: true},
                        Network.TIMEOUT_ACTION_MS);
                } catch (error) {
                    errors.exception(error);
                    return;
                }
                // File Sync is now off on the server: that is the starting value, not a change.
                if (filesync) {
                    filesync.checked = false;
                    filesync.defaultChecked = false;
                    initial.set(filesync, '0');
                }
                refresh();
                loadStatus();
            }
        });

        // Closing with changes asks first. A closed modal is removed with its listeners.
        const hide = modal.hide.bind(modal);
        let closing = false;
        const close = () => {
            closing = true;
            window.clearTimeout(timer);
            document.removeEventListener('local_dixeo_syncstatus_updated', onPillStatus);
            modal.destroy();
        };
        // Core calls hide() for Escape, the close button and destroy().
        modal.hide = async() => {
            if (closing) {
                hide();
                return;
            }
            if (pending().length) {
                const [title, body, yes] = await getStrings([
                    {key: 'settings_modal_unsaved_title', component: 'local_dixeo'},
                    {key: 'settings_modal_unsaved_confirm', component: 'local_dixeo'},
                    {key: 'sitesettings_discard', component: 'local_dixeo'},
                ]);
                if (!await confirm({title, body, yes})) {
                    return;
                }
            }
            close();
        };
        footer.querySelector(SELECTORS.cancel).addEventListener('click', () => modal.hide());

        footer.querySelector(SELECTORS.save).addEventListener('click', async(e) => {
            const button = e.currentTarget;
            if (newcourse) {
                // Every value that differs from the new-course default goes to the form.
                const chosen = {};
                inputs.filter((input) => input !== formmaster && valueOf(input) !== defaults.get(input)).forEach((input) => {
                    chosen[keyOf(input)] = valueOf(input);
                });
                // The settings the course is created without, for the form's summary.
                paintDeclined();
                const declined = [...root.querySelectorAll(SELECTORS.declined)]
                    .filter((text) => !text.hidden)
                    .map((text) => root.querySelector(`[data-dixeo-setting="${text.dataset.for}"]`))
                    .filter(Boolean)
                    .map(keyOf)
                    .filter(Boolean);
                close();
                if (onsave) {
                    onsave(chosen, master ? master.checked : null, declined);
                }
                return;
            }
            const settings = pending().map((input) => {
                const [component, name] = (input.dataset.dixeoSetting || '').split('__');
                return {component, name, value: valueOf(input)};
            });
            button.disabled = true;
            let result = null;
            try {
                result = await call('local_dixeo_save_course_settings', {courseid, basis: root.dataset.basis, settings},
                    Network.TIMEOUT_ACTION_MS);
            } catch (error) {
                button.disabled = false;
                if (error && error.errorcode === 'settings_changed') {
                    const [title, ok] = await getStrings([
                        {key: 'error', component: 'core'},
                        {key: 'ok', component: 'core'},
                    ]);
                    await Dialog.alert({title, body: error.message, ok});
                    return;
                }
                errors.exception(error);
                return;
            }
            close();
            if (reload) {
                window.location.reload();
            } else if (onsaved) {
                onsaved(result);
            } else {
                addToast(await getString('changessaved'));
            }
        });

        refresh();
    };

    return {
        open: open,
    };
});
