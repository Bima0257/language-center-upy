const DATE_ONLY_PATTERN = /^\d{4}-\d{2}-\d{2}$/;

/**
 * Convert an ISO datetime or date-only value into the local date string
 * expected by date inputs (YYYY-MM-DD).
 */
export function toDateInput(value) {
    if (!value) return '';

    if (typeof value === 'string' && DATE_ONLY_PATTERN.test(value)) {
        return value;
    }

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '';

    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}
