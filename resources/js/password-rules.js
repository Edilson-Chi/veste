/**
 * The live checklist on the sign up form (FR004-LS004).
 *
 * This mirrors Illuminate\Validation\Rules\Password as configured in
 * app/Providers/AppServiceProvider.php (min 8, mixedCase, numbers, symbols),
 * and deliberately uses the same Unicode patterns Laravel uses, so the
 * checklist and the server cannot disagree about what counts. The server
 * stays the source of truth: this only gives instant feedback.
 *
 * If you change the policy, change both places.
 */
export const PASSWORD_MIN_LENGTH = 8;

export const passwordRules = [
    {
        id: 'length',
        label: '8+ characters',
        // Array.from counts code points, not UTF-16 units, like PHP's mb_strlen.
        test: (value) => Array.from(value).length >= PASSWORD_MIN_LENGTH,
    },
    {
        id: 'number',
        label: 'A number',
        test: (value) => /\p{N}/u.test(value),
    },
    {
        id: 'case',
        label: 'Upper & lowercase',
        test: (value) => /(\p{Ll}+.*\p{Lu})|(\p{Lu}+.*\p{Ll})/u.test(value),
    },
    {
        id: 'symbol',
        label: 'A special character',
        test: (value) => /\p{Z}|\p{S}|\p{P}/u.test(value),
    },
];
