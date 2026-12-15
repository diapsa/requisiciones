import type { MouseEvent } from 'react';

/**
 * Tell the dialog around the form that it has changes. For buttons that fill in answers: React changes them without any
 * input event, and the dialog needs one to ask before closing.
 */
export function announceFormChange(event: MouseEvent<HTMLElement>): void {
    event.currentTarget.dispatchEvent(new Event('input', { bubbles: true }));
}
