type PasswordRequirement = {
    label: string;
    isMet: (password: string) => boolean;
};

/**
 * What a new password needs, from the rules the server sends (`minlength: 12; required: upper; …`), so the list always
 * says what is really required. The expressions are the ones Laravel checks.
 */
export function passwordRequirements(
    passwordRules: string,
): PasswordRequirement[] {
    const minimumLength = Number(
        passwordRules.match(/minlength: (\d+)/)?.[1] ?? 0,
    );
    const requires = (kind: string) =>
        passwordRules.includes(`required: ${kind};`);

    const requirements: (PasswordRequirement | false)[] = [
        minimumLength > 0 && {
            label: `${minimumLength} caracteres o más`,
            isMet: (password) => Array.from(password).length >= minimumLength,
        },
        requires('upper') && {
            label: 'Una mayúscula',
            isMet: (password) => /\p{Lu}/u.test(password),
        },
        requires('upper') && {
            label: 'Una minúscula',
            isMet: (password) => /\p{Ll}/u.test(password),
        },
        requires('lower') &&
            !requires('upper') && {
                label: 'Una letra',
                isMet: (password) => /\p{L}/u.test(password),
            },
        requires('digit') && {
            label: 'Un número',
            isMet: (password) => /\p{N}/u.test(password),
        },
        requires('special') && {
            label: 'Un símbolo',
            isMet: (password) => /[\p{Z}\p{S}\p{P}]/u.test(password),
        },
    ];

    return requirements.filter((requirement) => requirement !== false);
}
