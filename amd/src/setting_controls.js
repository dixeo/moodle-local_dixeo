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
 * Setting rows of local_dixeo/site_settings_row, shared by the site page and the course settings modal:
 * values, the chip multiselect, rows that depend on a switch, and the "Changed, was … / Undo" chip.
 *
 * @module     local_dixeo/setting_controls
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define([], function() {

    const SELECTORS = {
        setting: '[data-dixeo-setting]',
        row: '[data-region="local_dixeo-row"]',
        act: '[data-region="local_dixeo-act"]',
        undo: '[data-action="local_dixeo-undo"]',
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
     * Show each row only while the switch it depends on is on, and each changed row's chip.
     *
     * @param {HTMLElement} root Element holding the rows.
     * @param {Function} isChanged Called with an input; true when it differs from its starting value.
     */
    const refreshRows = (root, isChanged) => {
        root.querySelectorAll(SELECTORS.row + '[data-requires]').forEach((row) => {
            const parent = root.querySelector(`[data-dixeo-setting="${row.dataset.requires}"]`);
            const parentrow = parent?.closest(SELECTORS.row);
            row.hidden = !parent || !parent.checked || Boolean(parentrow?.hidden);
        });
        root.querySelectorAll(SELECTORS.row).forEach((row) => {
            const act = row.querySelector(SELECTORS.act);
            if (act) {
                act.hidden = ![...row.querySelectorAll(SELECTORS.setting)].some(isChanged);
            }
        });
    };

    /**
     * Wire the chip multiselects and the Undo buttons, and call back on every change of a setting.
     *
     * @param {HTMLElement} root Element holding the rows.
     * @param {Function} onChange Called after any setting changed.
     */
    const bindControls = (root, onChange) => {
        root.addEventListener('change', (e) => {
            const add = e.target.closest(SELECTORS.multiadd);
            if (add && add.value !== '') {
                const value = add.value;
                add.value = '';
                setMultiOption(add.closest(SELECTORS.multi), value, true);
                return;
            }
            if (e.target.matches(SELECTORS.setting)) {
                onChange(e.target);
            }
        });
        root.addEventListener('input', (e) => {
            if (e.target.matches(SELECTORS.setting) && e.target.type !== 'checkbox') {
                onChange(e.target);
            }
        });
        root.addEventListener('click', (e) => {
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
                onChange(null);
                row.querySelector('input:not([type="hidden"]), select:not([hidden]), textarea')?.focus();
            }
        });
    };

    return {
        SELECTORS: SELECTORS,
        valueOf: valueOf,
        renderedValueOf: renderedValueOf,
        restore: restore,
        syncMulti: syncMulti,
        setMultiOption: setMultiOption,
        refreshRows: refreshRows,
        bindControls: bindControls,
    };
});
