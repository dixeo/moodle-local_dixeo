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
    row: '[data-region="local_dixeo-row"]',
    act: '[data-region="local_dixeo-act"]',
    undo: '[data-action="local_dixeo-undo"]',
    more: '[data-action="local_dixeo-more"]',
    morerow: '[data-region="local_dixeo-more-row"]',
    morerows: '[data-region="local_dixeo-more"]',
    card: '.ldx-panel',
    multi: '[data-region="local_dixeo-multi"]',
    multivalue: '[data-region="local_dixeo-multi-value"]',
    multiadd: '[data-region="local_dixeo-multi-add"]',
    chipremove: '[data-action="local_dixeo-chip-remove"]',
};

/**
 * Current value of a setting input.
 *
 * @param {HTMLInputElement|HTMLSelectElement|HTMLTextAreaElement} input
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
 * @param {HTMLInputElement|HTMLSelectElement|HTMLTextAreaElement} input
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
 * Put a setting input back to the value the page rendered.
 *
 * @param {HTMLInputElement|HTMLSelectElement|HTMLTextAreaElement} input
 */
const restore = (input) => {
    if (input.type === 'checkbox') {
        input.checked = input.defaultChecked;
    } else if (input.tagName === 'SELECT') {
        [...input.options].forEach((option) => {
            option.selected = option.defaultSelected;
        });
        if (!input.multiple && !input.selectedOptions.length && input.options.length) {
            input.options[0].selected = true;
        }
    } else {
        input.value = input.defaultValue;
    }
};

/**
 * Show the chips and the "Add" choices of a multiselect from its hidden select.
 *
 * @param {HTMLElement} multi The multiselect container.
 */
const syncMulti = (multi) => {
    const select = multi.querySelector(SELECTORS.multivalue);
    const selected = new Set([...select.selectedOptions].map((option) => option.value));
    multi.querySelectorAll(SELECTORS.chipremove).forEach((chip) => {
        chip.hidden = !selected.has(chip.dataset.value);
    });
    [...multi.querySelector(SELECTORS.multiadd).options].forEach((option) => {
        if (option.value !== '') {
            option.hidden = selected.has(option.value);
            option.disabled = selected.has(option.value);
        }
    });
};

/**
 * Change one option of a multiselect and tell the form.
 *
 * @param {HTMLElement} multi The multiselect container.
 * @param {string} value Option value.
 * @param {boolean} selected Whether the option is now selected.
 */
const setMultiOption = (multi, value, selected) => {
    const select = multi.querySelector(SELECTORS.multivalue);
    const option = [...select.options].find((item) => item.value === value);
    if (option) {
        option.selected = selected;
        syncMulti(multi);
        select.dispatchEvent(new Event('change', {bubbles: true}));
    }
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
 * The section menu: a click scrolls to its section, and the section at the top of the screen is highlighted.
 *
 * @param {HTMLElement} page The page region.
 */
const initNav = (page) => {
    const nav = page.querySelector('[data-region="local_dixeo-nav"]');
    if (!nav) {
        return;
    }
    const links = [...nav.querySelectorAll('a[href^="#"]')];
    const sectionOf = (link) => document.getElementById(link.getAttribute('href').slice(1));
    const highlight = (current) => {
        links.forEach((link) => {
            const iscurrent = link === current;
            link.classList.toggle('ldx-nav-link--current', iscurrent);
            if (iscurrent) {
                link.setAttribute('aria-current', 'true');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    };
    // A clicked link stays current until the user scrolls: a section near the end may never reach the top.
    let clicked = null;
    // The current section is the last shown one whose top has passed a line near the top of the screen.
    // Over the last screenful of scrolling the line slides down to the bottom of the screen, so short
    // sections at the end still become current before the page runs out.
    const update = () => {
        if (clicked) {
            highlight(clicked);
            return;
        }
        const scroller = document.scrollingElement;
        const height = window.innerHeight;
        const remaining = scroller.scrollHeight - scroller.scrollTop - height;
        const top = Math.min(200, height / 3);
        const line = remaining < height ? top + (height - top) * (1 - Math.max(remaining, 0) / height) : top;
        const shown = links.filter((link) => sectionOf(link)?.offsetParent);
        let current = shown[0];
        shown.forEach((link) => {
            if (sectionOf(link).getBoundingClientRect().top <= line) {
                current = link;
            }
        });
        highlight(current);
    };
    let pending = false;
    const schedule = () => {
        if (!pending) {
            pending = true;
            window.requestAnimationFrame(() => {
                pending = false;
                update();
            });
        }
    };
    nav.addEventListener('click', (e) => {
        const link = e.target.closest('a[href^="#"]');
        const section = link && sectionOf(link);
        if (!section) {
            return;
        }
        e.preventDefault();
        section.scrollIntoView({behavior: 'smooth', block: 'start'});
        clicked = link;
        highlight(link);
    });
    const release = () => {
        if (clicked) {
            clicked = null;
            schedule();
        }
    };
    ['wheel', 'touchstart', 'keydown', 'mousedown'].forEach((type) => {
        document.addEventListener(type, release, {passive: true});
    });
    // Moodle may scroll an inner container instead of the window, so listen in the capture phase.
    document.addEventListener('scroll', schedule, {capture: true, passive: true});
    window.addEventListener('resize', schedule);
    page.addEventListener('change', schedule);
    update();
};

/**
 * Wire the page.
 */
export const init = () => {
    const page = document.querySelector('[data-region="local_dixeo-site-settings"]');
    const modaldata = page ? JSON.parse(page.dataset.modal || '{}') : {};
    if (page) {
        initNav(page);
    }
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
    // The rendered values, not the current ones: a control may already have been changed before this script ran.
    const initial = new Map(inputs.map((input) => [input, renderedValueOf(input)]));
    const dependent = form.querySelector(SELECTORS.dependent);
    const master = form.querySelector(SELECTORS.master);
    const changed = (input) => valueOf(input) !== initial.get(input);

    FormChangeChecker.watchForm(form);
    form.querySelectorAll(SELECTORS.multi).forEach(syncMulti);

    const refresh = async() => {
        // A row shows only while the switch it depends on is on, and that switch's row is shown.
        form.querySelectorAll(SELECTORS.row + '[data-requires]').forEach((row) => {
            const parent = form.querySelector(`[data-dixeo-setting="${row.dataset.requires}"]`);
            const parentrow = parent?.closest(SELECTORS.row);
            row.hidden = !parent || !parent.checked || Boolean(parentrow?.hidden);
        });
        // Each changed row says what it was, with an Undo.
        form.querySelectorAll(SELECTORS.row).forEach((row) => {
            const act = row.querySelector(SELECTORS.act);
            if (!act) {
                return;
            }
            act.hidden = ![...row.querySelectorAll(SELECTORS.setting)].some((input) => initial.has(input) && changed(input));
        });
        // Settings hidden while Dixeo is off are not saved, so they are not counted.
        const masteroff = master && !master.checked;
        const total = inputs
            .filter((input) => !(masteroff && dependent && dependent.contains(input)))
            .filter(changed).length;
        if (total === 0) {
            savebar.hidden = true;
            FormChangeChecker.resetFormDirtyState(form);
            return;
        }
        // Our own strings, which bold the number of changes.
        count.innerHTML = total === 1
            ? await getString('sitesettings_pending_one', 'local_dixeo')
            : await getString('sitesettings_pending_many', 'local_dixeo', total);
        savebar.hidden = false;
    };

    form.addEventListener('change', (e) => {
        if (e.target.matches(SELECTORS.setting)) {
            refresh();
        }
    });
    form.addEventListener('input', (e) => {
        if (e.target.matches(SELECTORS.setting)) {
            refresh();
        }
    });
    form.addEventListener('change', (e) => {
        const add = e.target.closest(SELECTORS.multiadd);
        if (add && add.value !== '') {
            const value = add.value;
            add.value = '';
            setMultiOption(add.closest(SELECTORS.multi), value, true);
        }
    });

    form.addEventListener('click', (e) => {
        const chip = e.target.closest(SELECTORS.chipremove);
        if (chip) {
            setMultiOption(chip.closest(SELECTORS.multi), chip.dataset.value, false);
            return;
        }
        const undo = e.target.closest(SELECTORS.undo);
        if (undo) {
            const row = undo.closest(SELECTORS.row);
            row.querySelectorAll(SELECTORS.setting).forEach(restore);
            row.querySelectorAll(SELECTORS.multi).forEach(syncMulti);
            refresh();
            row.querySelector('input:not([type="hidden"]), select:not([hidden]), textarea')?.focus();
            return;
        }
        const more = e.target.closest(SELECTORS.more);
        if (more) {
            const card = more.closest(SELECTORS.card);
            const hidden = [...card.querySelectorAll(SELECTORS.morerows)];
            hidden.forEach((element) => {
                element.hidden = false;
            });
            more.closest(SELECTORS.morerow).remove();
            hidden[0]?.querySelector('input:not([type="hidden"]), select:not([hidden]), textarea')?.focus();
        }
    });

    form.querySelector(SELECTORS.discard).addEventListener('click', () => {
        inputs.forEach(restore);
        form.querySelectorAll(SELECTORS.multi).forEach(syncMulti);
        refresh();
    });

    form.addEventListener('submit', () => FormChangeChecker.markFormSubmitted(form));

    // Count anything changed before this script ran.
    refresh();
};
