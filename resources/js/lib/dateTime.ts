export const parseDateSafe = (value: unknown): Date | null => {
    if (value === null || value === undefined || value === '') {
        return null;
    }

    if (value instanceof Date) {
        return Number.isNaN(value.getTime()) ? null : value;
    }

    if (typeof value !== 'string' && typeof value !== 'number') {
        return null;
    }

    const str = String(value).trim();
    if (str === '' || str === '-') {
        return null;
    }

    const normalized =
        /^\d{4}-\d{2}-\d{2}\s\d{2}:\d{2}:\d{2}$/.test(str) && !str.includes('T')
            ? `${str.replace(' ', 'T')}Z`
            : str;

    const date = new Date(normalized);

    return Number.isNaN(date.getTime()) ? null : date;
};

const pad2 = (num: number): string => String(num).padStart(2, '0');

export const formatDateOnly = (value: unknown): string => {
    const date = parseDateSafe(value);
    if (!date) {
        return '-';
    }

    return `${date.getFullYear()}-${pad2(date.getMonth() + 1)}-${pad2(date.getDate())}`;
};

export const formatTimeOnly = (value: unknown): string => {
    const date = parseDateSafe(value);
    if (!date) {
        return '-';
    }

    return `${pad2(date.getHours())}:${pad2(date.getMinutes())}:${pad2(date.getSeconds())}`;
};

export const formatDateFirst = (value: unknown): string => {
    const date = parseDateSafe(value);
    if (!date) {
        return '-';
    }

    return `${formatDateOnly(date)} ${formatTimeOnly(date)}`;
};

export const resolveUserTypeLabel = (row: {
    user_type?: string | null;
    is_bot?: boolean;
    user_email?: string | null;
    user_name?: string | null;
}): 'Bot' | 'Registered' | 'Guest' => {
    if (row.user_type === 'bot' || row.is_bot) {
        return 'Bot';
    }

    if (
        row.user_type === 'registered' ||
        (row.user_email !== null &&
            row.user_email !== undefined &&
            row.user_email !== '' &&
            row.user_email !== '-') ||
        (row.user_name !== null &&
            row.user_name !== undefined &&
            row.user_name !== '' &&
            row.user_name !== 'Anonymous Visitor' &&
            row.user_name !== 'Guest / System')
    ) {
        return 'Registered';
    }

    return 'Guest';
};
