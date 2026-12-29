import { registerDate, registerStatus } from '@/features/documents/register';

/** staff.password_reset becomes "Staff: password reset". */
export function auditAction(action: string) {
    const [area, event] = action.split('.');

    return `${registerStatus(area)}: ${event.replaceAll('_', ' ')}`;
}

/** What was changed. A holiday is recorded by its date. */
export function auditTarget(target: string) {
    return /^\d{4}-\d{2}-\d{2}$/.test(target) ? registerDate(target) : target;
}
