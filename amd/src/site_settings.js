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
 * Dixeo site page: shows the save bar while changes wait to be saved.
 *
 * @module     local_dixeo/site_settings
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import $ from 'jquery';
import Autocomplete from 'core/form-autocomplete';
import {getString, getStrings} from 'core/str';
import * as FormChangeChecker from 'core_form/changechecker';
import Ajax from 'core/ajax';
import ModalSaveCancel from 'core/modal_save_cancel';
import ModalEvents from 'core/modal_events';
import Notification from 'core/notification';
import Templates from 'core/templates';

const SELECTORS = {
    form: '[data-region="local_dixeo-site-settings-form"]',
    setting: '[data-dixeo-setting]',
    savebar: '[data-region="local_dixeo-savebar"]',
    count: '[data-region="local_dixeo-savebar-count"]',
    discard: '[data-action="local_dixeo-discard"]',
    master: '[data-dixeo-setting="enabled"]',
    dependent: '[data-region="local_dixeo-dependent"]',
};

/**
 * Current value of a setting input.
 *
 * @param {HTMLInputElement|HTMLSelectElement} input
 * @returns {string}
 */
const valueOf = (input) => {
    if (input.type === 'checkbox') {
        return input.checked ? '1' : '0';
    }
    if (input.multiple) {
        return [...input.selectedOptions].map((option) => option.value).sort().join(',');
    }
    return input.value;
};

/**
 * Value of a setting input as the page rendered it, before any change by the user or the browser.
 *
 * @param {HTMLInputElement|HTMLSelectElement} input
 * @returns {string}
 */
const renderedValueOf = (input) => {
    if (input.type === 'checkbox') {
        return input.defaultChecked ? '1' : '0';
    }
    if (input.tagName === 'SELECT') {
        const selected = [...input.options].filter((option) => option.defaultSelected).map((option) => option.value);
        if (input.multiple) {
            return selected.sort().join(',');
        }
        return selected.length ? selected[0] : (input.options[0]?.value ?? '');
    }
    return input.defaultValue;
};

/**
 * Error messages shown in the modal for each failed result of local_dixeo_test_connection.
 */
const ERRORS = {
    rejected: ['sitesettings_conn_rejected', 'sitesettings_conn_rejected_desc'],
    unreachable: ['sitesettings_conn_unreachable', 'sitesettings_conn_unreachable_desc'],
    https: ['sitesettings_conn_https'],
    nokey: ['sitesettings_conn_nokey'],
};

/**
 * Show an error in the open modal.
 *
 * @param {HTMLElement} body Modal body.
 * @param {string} result Result code from the web service.
 */
const showError = async(body, result) => {
    const keys = ERRORS[result] || ERRORS.unreachable;
    const strings = await getStrings(keys.map((key) => ({key, component: 'local_dixeo'})));
    const text = body.querySelector('[data-region="local_dixeo-conn-error-text"]');
    text.innerHTML = '';
    const title = document.createElement('strong');
    title.textContent = strings[0];
    text.append(title);
    if (strings[1]) {
        text.append(document.createElement('br'), strings[1]);
    }
    body.querySelector('[data-region="local_dixeo-conn-error"]').hidden = false;
    const field = result === 'https' || result === 'unreachable' ? '#ldx-conn-url' : '#ldx-conn-key';
    body.querySelectorAll('.ldx-field .form-control').forEach((input) => input.classList.remove('is-invalid'));
    body.querySelector(field).classList.add('is-invalid');
};

/**
 * Open the Connect to Dixeo modal.
 *
 * @param {Object} context Template context for site_settings_connect_modal.
 */
const openConnectModal = async(context) => {
    const modal = await ModalSaveCancel.create({
        title: getString('sitesettings_conn_title', 'local_dixeo'),
        body: Templates.render('local_dixeo/site_settings_connect_modal', context),
        buttons: {save: getString('sitesettings_conn_testsave', 'local_dixeo')},
        removeOnClose: true,
        show: true,
    });
    const root = modal.getRoot()[0];
    root.classList.add('ldx-modal');
    root.querySelector('.modal-dialog').classList.add('modal-dialog-centered');
    // The mockup puts the intro under the title, in the header.
    const title = root.querySelector('.modal-title');
    const heading = document.createElement('div');
    const intro = document.createElement('p');
    intro.className = 'ldx-modal-intro';
    intro.textContent = await getString('sitesettings_conn_intro', 'local_dixeo');
    title.before(heading);
    heading.append(title, intro);
    await modal.getBodyPromise();
    const body = modal.getBody()[0];
    const fields = [...body.querySelectorAll('.ldx-field .form-control')];
    const warning = body.querySelector('[data-region="local_dixeo-conn-warning"]');

    body.addEventListener('input', () => {
        if (warning) {
            warning.hidden = !fields.some((input) => input.value.trim() !== input.dataset.initial);
        }
    });

    modal.getRoot().on(ModalEvents.save, (e) => {
        e.preventDefault();
        const value = (name) => body.querySelector(`[name="${name}"]`).value.trim();
        const button = root.querySelector('[data-action="save"]');
        button.disabled = true;
        Ajax.call([{
            methodname: 'local_dixeo_test_connection',
            args: {url: value('url'), apikey: value('apikey'), namespace: value('namespace') || 'default'},
        }])[0].then((response) => {
            if (response.result === 'saved') {
                window.location.reload();
                return;
            }
            button.disabled = false;
            showError(body, response.result);
        }).catch((error) => {
            button.disabled = false;
            Notification.exception(error);
        });
    });
};

/**
 * Wire the page.
 */
export const init = () => {
    const page = document.querySelector('[data-region="local_dixeo-site-settings"]');
    const modaldata = page ? JSON.parse(page.dataset.modal || '{}') : {};
    document.addEventListener('click', (e) => {
        const button = e.target.closest('[data-action="local_dixeo-connect"]');
        if (!button) {
            return;
        }
        openConnectModal(modaldata);
    });

    const form = document.querySelector(SELECTORS.form);
    if (!form) {
        return;
    }
    const savebar = form.querySelector(SELECTORS.savebar);
    const count = form.querySelector(SELECTORS.count);
    const inputs = [...form.querySelectorAll(SELECTORS.setting)].filter((input) => !input.disabled);
    // The rendered values, not the current ones: the switch may already have been flipped before this script ran.
    const initial = new Map(inputs.map((input) => [input, renderedValueOf(input)]));

    FormChangeChecker.watchForm(form);

    form.querySelectorAll('select[multiple][data-dixeo-setting]').forEach((select) => {
        if (!select.disabled) {
            getString('sitesettings_global_tutor_hide_add', 'local_dixeo')
                .then((placeholder) => Autocomplete.enhance('#' + select.id, false, false, placeholder))
                .catch(Notification.exception);
        }
    });

    const dependent = form.querySelector(SELECTORS.dependent);
    const master = form.querySelector(SELECTORS.master);

    const refresh = async() => {
        // Settings hidden while Dixeo is off are not saved, so they are not counted.
        const masteroff = master && !master.checked;
        const changed = inputs
            .filter((input) => !(masteroff && dependent && dependent.contains(input)))
            .filter((input) => valueOf(input) !== initial.get(input)).length;
        if (changed === 0) {
            savebar.hidden = true;
            FormChangeChecker.resetFormDirtyState(form);
            return;
        }
        // Our own strings, which bold the number of changes.
        count.innerHTML = changed === 1
            ? await getString('sitesettings_pending_one', 'local_dixeo')
            : await getString('sitesettings_pending_many', 'local_dixeo', changed);
        savebar.hidden = false;
    };

    // The autocomplete reports its changes as jQuery events, which native listeners do not receive.
    $(form).on('change', SELECTORS.setting, refresh);

    form.querySelector(SELECTORS.discard).addEventListener('click', () => {
        // Reloading also resets the autocomplete chips, which do not follow their select.
        FormChangeChecker.resetFormDirtyState(form);
        window.location.reload();
    });

    form.addEventListener('submit', () => FormChangeChecker.markFormSubmitted(form));

    // Count anything changed before this script ran.
    refresh();
};
