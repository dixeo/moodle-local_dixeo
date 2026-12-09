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
 * @module     local_dixeo/course_settings
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Fragment from 'core/fragment';
import Modal from 'core/modal';
import Notification from 'core/notification';
import Templates from 'core/templates';
import {add as addToast} from 'core/toast';
import {getString, getStrings} from 'core/str';
import * as UserDate from 'core/user_date';
import {SELECTORS as ROW, bindControls, refreshRows, renderedValueOf, valueOf} from 'local_dixeo/setting_controls';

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
    syncnow: '[data-action="local_dixeo-cm-syncnow"]',
    deleterow: '[data-region="local_dixeo-cm-delete"]',
    deletelink: '[data-action="local_dixeo-cm-delete"]',
    count: '[data-region="local_dixeo-cm-count"]',
    save: '[data-action="local_dixeo-cm-save"]',
    cancel: '[data-action="local_dixeo-cm-cancel"]',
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
 * Call one web service.
 *
 * @param {string} methodname
 * @param {Object} args
 * @returns {Promise}
 */
const call = (methodname, args) => Ajax.call([{methodname, args}])[0];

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
 * The File Sync status line, the Sync now button and the delete link.
 *
 * @param {HTMLElement} root Modal body.
 * @param {Object} status Result of local_dixeo_get_file_sync_status.
 */
const paintStatus = async(root, status) => {
    const box = root.querySelector(SELECTORS.status);
    if (!box) {
        return;
    }
    const counts = countFiles(status);
    const total = counts.synced + counts.syncing + counts.errors + counts.ignored;
    const deleterow = root.querySelector(SELECTORS.deleterow);
    if (deleterow) {
        deleterow.hidden = counts.synced === 0;
    }
    if (total === 0) {
        box.hidden = true;
        return;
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
    const text = box.querySelector(SELECTORS.statustext);
    const first = document.createElement('b');
    first.textContent = parts[0];
    const rest = document.createElement('span');
    rest.className = 'ldx-cm-status-rest';
    rest.textContent = parts.slice(1).map((part) => ' · ' + part).join('');
    text.replaceChildren(first, rest);
    const state = counts.errors ? 'error' : (counts.syncing || status.status === 'syncing' ? 'syncing' : 'ok');
    const icon = box.querySelector(SELECTORS.statusicon);
    icon.className = 'ldx-cm-status-icon ldx-cm-status-icon--' + state;
    icon.innerHTML = ICONS[state];
    box.hidden = false;
};

/**
 * Open the modal for one course.
 *
 * @param {Object} options
 * @param {number} options.contextid Course context id.
 * @param {number} options.courseid Course id.
 * @param {string} options.coursename Course name shown under the title.
 * @param {string} options.tab Tab to show first: filesync or tutor.
 * @param {boolean} options.reload Reload the page after a save; off inside a form, which would lose its edits.
 * @returns {Promise}
 */
export const open = async({contextid, courseid, coursename, tab, reload}) => {
    const title = await getString('coursesettings_title', 'local_dixeo');
    const modal = await Modal.create({
        title,
        body: Fragment.loadFragment('local_dixeo', 'course_settings', contextid, {tab: tab || ''}),
        footer: Templates.render('local_dixeo/course_settings_footer', {}),
        large: true,
        removeOnClose: true,
    });
    const element = modal.getRoot()[0];
    element.querySelector('.modal-dialog').classList.add('modal-dialog-centered', 'modal-dialog-scrollable', 'ldx-cm-dialog');
    if (coursename) {
        const heading = element.querySelector('.modal-title');
        const sub = document.createElement('span');
        sub.className = 'ldx-cm-course';
        sub.textContent = coursename;
        heading.after(sub);
    }
    modal.show();
    await modal.getBodyPromise();
    await modal.getFooterPromise();

    const root = element.querySelector(SELECTORS.root);
    if (!root) {
        return;
    }
    const footer = element.querySelector('.modal-footer');
    const inputs = [...root.querySelectorAll(ROW.setting)].filter((input) => !input.disabled);
    const initial = new Map(inputs.map((input) => [input, renderedValueOf(input)]));
    const master = root.querySelector(SELECTORS.master);
    const changed = (input) => initial.has(input) && valueOf(input) !== initial.get(input);
    // With Dixeo off the tabs are hidden, and their changes are neither counted nor saved.
    const pending = () => inputs.filter(changed).filter((input) => !master || master.checked || input === master);

    // Strings arrive asynchronously: only the latest refresh writes them.
    let refreshes = 0;
    const refresh = async() => {
        const token = ++refreshes;
        refreshRows(root, changed);
        const total = pending().length;
        footer.querySelector(SELECTORS.save).disabled = total === 0;
        const dots = [...root.querySelectorAll(SELECTORS.panel)].map((panel) => [
            root.querySelector(`${SELECTORS.tab}[data-tab="${panel.dataset.tab}"] ${SELECTORS.dot}`),
            [...panel.querySelectorAll(ROW.setting)].filter(changed).length,
        ]);
        const labels = await Promise.all(dots.map(([, count]) => (count === 1
            ? getString('coursesettings_tabchanges_one', 'local_dixeo')
            : getString('coursesettings_tabchanges_many', 'local_dixeo', count))));
        const text = total === 0 ? '' : (total === 1
            ? await getString('sitesettings_pending_one', 'local_dixeo')
            : await getString('sitesettings_pending_many', 'local_dixeo', total));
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

    // Turning Dixeo on while File Sync is on sends the course's files when saved: say so first.
    const confirmMaster = async() => {
        const filesync = root.querySelector(SELECTORS.filesync);
        if (!master.checked || initial.get(master) === '1' || !filesync?.checked) {
            return;
        }
        try {
            const strings = await getStrings([
                {key: 'coursesettings_confirmon_title', component: 'local_dixeo'},
                {key: 'coursesettings_confirmon', component: 'local_dixeo'},
                {key: 'coursesettings_confirmon_yes', component: 'local_dixeo'},
            ]);
            await Notification.saveCancelPromise(...strings);
        } catch (e) {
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

    // File Sync status: read now, and again every few seconds while files are being sent.
    let timer = null;
    const loadStatus = async() => {
        window.clearTimeout(timer);
        if (!root.isConnected || !root.querySelector(SELECTORS.status)) {
            return;
        }
        try {
            const status = await call('local_dixeo_get_file_sync_status', {courseid});
            await paintStatus(root, status);
            if (status.status === 'syncing' || countFiles(status).syncing) {
                timer = window.setTimeout(loadStatus, POLL_SECONDS * 1000);
            }
        } catch (e) {
            Notification.exception(e);
        }
    };
    loadStatus();

    root.addEventListener('click', async(e) => {
        if (e.target.closest(SELECTORS.syncnow)) {
            const button = e.target.closest(SELECTORS.syncnow);
            button.disabled = true;
            try {
                await call('local_dixeo_trigger_file_sync', {courseid});
            } catch (error) {
                Notification.exception(error);
            }
            button.disabled = false;
            loadStatus();
            return;
        }
        if (e.target.closest(SELECTORS.deletelink)) {
            const strings = await getStrings([
                {key: 'coursesettings_delete_title', component: 'local_dixeo'},
                {key: 'coursesettings_delete_confirm', component: 'local_dixeo'},
                {key: 'coursesettings_delete_yes', component: 'local_dixeo'},
            ]);
            try {
                await Notification.deleteCancelPromise(...strings);
            } catch (error) {
                return;
            }
            try {
                await call('local_dixeo_set_file_sync_enabled', {courseid, enabled: false, removefiles: true});
            } catch (error) {
                Notification.exception(error);
                return;
            }
            // File Sync is now off on the server: that is the starting value, not a change.
            const filesync = root.querySelector(SELECTORS.filesync);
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
        modal.destroy();
    };
    // Core calls hide() for Escape, the close button and destroy().
    modal.hide = async() => {
        if (closing) {
            hide();
            return;
        }
        if (pending().length) {
            const strings = await getStrings([
                {key: 'settings_modal_unsaved_title', component: 'local_dixeo'},
                {key: 'settings_modal_unsaved_confirm', component: 'local_dixeo'},
                {key: 'sitesettings_discard', component: 'local_dixeo'},
            ]);
            try {
                await Notification.saveCancelPromise(...strings);
            } catch (e) {
                return;
            }
        }
        close();
    };
    footer.querySelector(SELECTORS.cancel).addEventListener('click', () => modal.hide());

    footer.querySelector(SELECTORS.save).addEventListener('click', async(e) => {
        const button = e.currentTarget;
        const settings = pending().map((input) => {
            const [component, name] = (input.dataset.dixeoSetting || '').split('__');
            return {component, name, value: valueOf(input)};
        });
        // Dixeo itself first, so the course is on before its features change.
        settings.sort((a, b) => Number(b.name === 'enabled') - Number(a.name === 'enabled'));
        button.disabled = true;
        try {
            await call('local_dixeo_save_settings', {contextid, settings});
        } catch (error) {
            button.disabled = false;
            Notification.exception(error);
            return;
        }
        close();
        if (reload) {
            window.location.reload();
        } else {
            addToast(await getString('changessaved'));
        }
    });

    refresh();
};
