import { useEffect, useId, useRef } from 'react';

/**
 * Confirmation in a native <dialog>. `showModal()` traps focus and makes the page behind it inert
 * without extra code. Esc and Cancel call `onCancel` directly (the parent unmounts the dialog), and
 * focus goes back to the button that opened it.
 */
export default function ConfirmDialog({ title, children, confirmLabel, onConfirm, onCancel }) {
    const dialogRef = useRef(null);
    const openerRef = useRef(document.activeElement);
    const titleId = useId();

    useEffect(() => {
        const dialog = dialogRef.current;
        const opener = openerRef.current;

        if (!dialog.open) {
            dialog.showModal();
        }

        return () => {
            if (opener?.isConnected) {
                opener.focus();
            }
        };
    }, []);

    function handleKeyDown(event) {
        if (event.key === 'Escape') {
            // Close through React state instead of the browser's own close, so both stay in step.
            event.preventDefault();
            onCancel();
        }
    }

    return (
        <dialog
            ref={dialogRef}
            onKeyDown={handleKeyDown}
            aria-labelledby={titleId}
            className="card m-auto w-full max-w-md p-5 backdrop:bg-gray-900/40"
        >
            <h2 id={titleId} className="text-lg font-semibold">{title}</h2>
            <div className="mt-2 text-sm text-gray-700">{children}</div>
            <div className="mt-5 flex justify-end gap-2">
                <button type="button" autoFocus onClick={onCancel} className="btn btn-secondary">
                    Cancel
                </button>
                <button type="button" onClick={onConfirm} className="btn btn-danger">
                    {confirmLabel}
                </button>
            </div>
        </dialog>
    );
}
