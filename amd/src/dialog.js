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
 * Dixeo confirmation and message dialogs: vertically centred, with a header, a body and a footer
 * that each have their own background, and the Dixeo footer buttons.
 *
 * @module     local_dixeo/dialog
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define([
    'core/local/modal/alert',
    'core/modal_delete_cancel',
    'core/modal_events',
    'core/modal_save_cancel',
], function(ModalAlert, ModalDeleteCancel, ModalEvents, ModalSaveCancel) {

    /**
     * Give a modal the Dixeo look: centred, with the Dixeo header and footer.
     *
     * @param {Object} modal Core modal.
     */
    const style = (modal) => {
        const root = modal.getRoot()[0];
        root.classList.add('ldx-modal');
        root.querySelector('.modal-dialog').classList.add('modal-dialog-centered');
    };

    /**
     * Dialog body from plain text or from trusted markup.
     *
     * @param {string|undefined} body Plain text.
     * @param {string|undefined} bodyHtml Trusted markup.
     * @returns {string} Markup for the modal body.
     */
    const bodyMarkup = (body, bodyHtml) => {
        const hastext = typeof body === 'string';
        const hashtml = typeof bodyHtml === 'string';
        if (hastext === hashtml) {
            throw new Error('local_dixeo/dialog: give exactly one of body and bodyHtml');
        }
        if (hashtml) {
            return bodyHtml;
        }
        const paragraph = document.createElement('p');
        paragraph.textContent = body;
        return paragraph.outerHTML;
    };

    /**
     * Ask for a confirmation.
     *
     * @param {Object} options
     * @param {string} options.title Dialog title.
     * @param {string} [options.body] Dialog text, shown as plain text.
     * @param {string} [options.bodyHtml] Dialog markup: lang strings or already-escaped HTML only.
     * @param {string} options.yes Label of the confirming button.
     * @param {boolean} [options.danger] A red confirming button, for actions that delete.
     * @returns {Promise<boolean>} True when confirmed; false when cancelled or closed.
     */
    const confirm = async({title, body, bodyHtml, yes, danger = false}) => {
        const type = danger ? ModalDeleteCancel : ModalSaveCancel;
        const modal = await type.create({
            title,
            body: bodyMarkup(body, bodyHtml),
            buttons: danger ? {'delete': yes} : {save: yes},
            removeOnClose: true,
        });
        style(modal);
        modal.getRoot()[0].classList.add('ldx-dialog');
        return new Promise((resolve) => {
            let confirmed = false;
            modal.getRoot().on(danger ? ModalEvents.delete : ModalEvents.save, () => {
                confirmed = true;
            });
            modal.getRoot().on(ModalEvents.hidden, () => resolve(confirmed));
            modal.show();
        });
    };

    /**
     * Show a message with one button that closes it.
     *
     * @param {Object} options
     * @param {string} options.title Dialog title.
     * @param {string} options.body Dialog text, shown as plain text.
     * @param {string} options.ok Label of the closing button.
     * @returns {Promise<void>} Resolved when the dialog is closed.
     */
    const alert = async({title, body, ok}) => {
        const modal = await ModalAlert.create({
            title,
            body: bodyMarkup(body, undefined),
            buttons: {cancel: ok},
            removeOnClose: true,
        });
        style(modal);
        modal.getRoot()[0].classList.add('ldx-dialog');
        return new Promise((resolve) => {
            modal.getRoot().on(ModalEvents.hidden, () => resolve());
            modal.show();
        });
    };

    return {
        alert: alert,
        confirm: confirm,
        style: style,
    };
});
