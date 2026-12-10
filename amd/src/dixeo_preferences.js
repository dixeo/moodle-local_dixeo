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
 * Dixeo preferences: a small modal with the user's own Dixeo choices.
 *
 * It shows the generation language when more than one language is installed, and the Terms of Use
 * status with a Review button that opens the terms, where the user can withdraw.
 *
 * @module     local_dixeo/dixeo_preferences
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define([
    'core/modal',
    'core/modal_events',
    'core/modal_save_cancel',
    'core/str',
    'core/templates',
    'core/toast',
    'local_dixeo/consent_gate',
    'local_dixeo/dialog',
    'local_dixeo/network',
], function(Modal, ModalEvents, ModalSaveCancel, Str, Templates, Toast, ConsentGate, Dialog, Network) {

    /** Reports unexpected failures in the core alert dialog. */
    const errors = Network.forComponent({component: 'local_dixeo'});

    /** @type {Promise|null} The modal being loaded, so repeated clicks open it once. */
    let opening = null;

    /**
     * Read through the network module.
     *
     * @param {string} methodname
     * @param {Object} args
     * @returns {Promise}
     */
    const read = (methodname, args) => Network.call({methodname, args}, {timeout: Network.TIMEOUT_STATUS_MS});

    /**
     * Write through the network module.
     *
     * @param {string} methodname
     * @param {Object} args
     * @returns {Promise}
     */
    const write = (methodname, args) => Network.call({methodname, args}, {timeout: Network.TIMEOUT_ACTION_MS});

    /**
     * Template context of the modal body.
     *
     * @param {Object} preferences Result of local_dixeo_get_preferences.
     * @param {Object|null} consent Result of local_dixeo_get_consent_manage, or null when it failed.
     * @returns {Object}
     */
    const bodyContext = (preferences, consent) => {
        const language = (preferences.preferences || []).find((preference) => preference.name === 'generation_language');
        return {
            language: language && language.show ? {
                options: (language.options || []).map((option) => ({
                    value: option.value,
                    label: option.label,
                    selected: option.value === language.value,
                })),
            } : null,
            consent: consent && consent.show ? {termsstatus: consent.termsstatus || ''} : null,
        };
    };

    /**
     * Open the terms, where the user can re-read them or withdraw, and keep the status line in step.
     *
     * @param {HTMLElement} button The Review button.
     * @param {HTMLElement|null} statusline The Terms status line of the preferences modal.
     * @returns {Promise}
     */
    const openTerms = async(button, statusline) => {
        const [title, manage] = await Promise.all([
            Str.get_string('consent_title', 'local_dixeo'),
            read('local_dixeo_get_consent_manage', {}),
        ]);
        if (!manage || !manage.show) {
            return;
        }
        const modal = await Modal.create({
            title,
            body: manage.html,
            large: true,
            removeOnClose: true,
            returnElement: button,
        });
        Dialog.style(modal);
        modal.show();
        const node = modal.getRoot()[0];
        const paint = (result) => {
            if (statusline && result.termsstatus) {
                statusline.textContent = result.termsstatus;
            }
            modal.setBody(result.html || '');
            ConsentGate.bindSave(node);
            ConsentGate.bindReview(node);
        };
        paint(manage);
        modal.getRoot().on('submit', 'form', (event) => {
            event.preventDefault();
            const form = event.target;
            const action = form.querySelector('[name="action"]')?.value || '';
            const processing = form.querySelector('[name="processing"]');
            const terms = form.querySelector('[name="terms"]');
            if (action === 'saveprocessing' && (!processing?.checked || !terms?.checked)) {
                return;
            }
            write('local_dixeo_save_consent', {action, processing: Boolean(processing?.checked)}).then((saved) => {
                if (saved.reload) {
                    window.location.reload();
                    return null;
                }
                paint(saved);
                if (saved.message) {
                    Toast.add(saved.message);
                }
                return null;
            }).catch(errors.exception);
        });
    };

    /**
     * Build and show the modal.
     *
     * @returns {Promise}
     */
    const show = async() => {
        const [preferences, consent, title, savelabel] = await Promise.all([
            read('local_dixeo_get_preferences', {}),
            read('local_dixeo_get_consent_manage', {}).catch(() => null),
            Str.get_string('preferences_link', 'local_dixeo'),
            Str.get_string('savechanges'),
        ]);
        const modal = await ModalSaveCancel.create({
            title,
            body: Templates.render('local_dixeo/dixeo_preferences', bodyContext(preferences, consent)),
            buttons: {save: savelabel},
            removeOnClose: true,
        });
        Dialog.style(modal);
        modal.show();
        await modal.getBodyPromise();

        const root = modal.getRoot()[0];
        const body = modal.getBody()[0];
        const select = body.querySelector('[data-preference="generation_language"]');
        const save = root.querySelector('[data-action="save"]');
        const initial = select ? select.value : '';
        const paintSave = () => {
            if (save) {
                save.disabled = !select || select.value === initial;
            }
        };
        paintSave();
        select?.addEventListener('change', paintSave);

        modal.getRoot().on(ModalEvents.save, (e) => {
            e.preventDefault();
            if (!select || select.value === initial) {
                modal.destroy();
                return;
            }
            save.disabled = true;
            write('local_dixeo_set_preferences', {preferences: [{name: 'generation_language', value: select.value}]})
                .then(() => {
                    modal.destroy();
                    return Str.get_string('changessaved');
                })
                .then((text) => Toast.add(text))
                .catch((failure) => {
                    save.disabled = false;
                    return errors.exception(failure);
                });
        });

        body.addEventListener('click', (e) => {
            const button = e.target.closest('[data-action="local_dixeo-prefs-review"]');
            if (button) {
                openTerms(button, body.querySelector('[data-region="local_dixeo-prefs-terms"]')).catch(errors.exception);
            }
        });
    };

    /**
     * Open the Dixeo preferences modal. Clicks while it loads open it once.
     *
     * @returns {Promise}
     */
    const open = () => {
        if (!opening) {
            opening = show().catch(errors.exception).then(() => {
                opening = null;
                return null;
            });
        }
        return opening;
    };

    return {
        open: open,
    };
});
