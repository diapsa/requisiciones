import { Check, Circle } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Label } from '@/components/ui/label';
import { passwordRequirements } from '@/lib/passwords';
import { cn } from '@/lib/utils';

/**
 * Where someone chooses a new password: what it needs is checked off while typing, and the confirmation only shows up
 * once the password has it all.
 */
export default function NewPasswordFields({
    passwordRules,
    error,
    onEdit,
}: {
    passwordRules: string;
    error?: string;
    /** To clear the error of the last attempt, which no longer speaks of what is being typed. */
    onEdit: () => void;
}) {
    const [password, setPassword] = useState('');
    const [confirmation, setConfirmation] = useState('');
    const [isConfirming, setIsConfirming] = useState(false);
    const [hasLeftConfirmation, setHasLeftConfirmation] = useState(false);

    const requirements = passwordRequirements(passwordRules).map(
        ({ label, isMet }) => ({ label, isMet: isMet(password) }),
    );
    const matches = confirmation === password;

    function changePassword(newPassword: string) {
        setPassword(newPassword);
        onEdit();

        /* It stays once shown, so correcting the password does not make the form jump or lose what was typed. */
        if (
            passwordRequirements(passwordRules).every(({ isMet }) =>
                isMet(newPassword),
            )
        ) {
            setIsConfirming(true);
        }
    }

    return (
        <>
            <div className="grid gap-2">
                <Label htmlFor="password" required>
                    Contraseña
                </Label>
                <PasswordInput
                    id="password"
                    name="password"
                    autoComplete="new-password"
                    required
                    autoFocus
                    value={password}
                    onChange={(event) => changePassword(event.target.value)}
                    passwordrules={passwordRules}
                    aria-invalid={Boolean(error)}
                    aria-describedby="password-requirements"
                />
                <InputError role="alert" message={error} />
                <ul
                    id="password-requirements"
                    className="mt-1 grid grid-cols-2 gap-x-4 gap-y-1.5 text-sm"
                >
                    {requirements.map(({ label, isMet }) => (
                        <li
                            key={label}
                            className={cn(
                                'flex items-center gap-2 transition-colors first:col-span-2',
                                isMet
                                    ? 'text-emerald-700 dark:text-emerald-400'
                                    : 'text-muted-foreground',
                            )}
                        >
                            {isMet ? (
                                <Check
                                    aria-hidden
                                    className="size-4 shrink-0"
                                />
                            ) : (
                                <Circle
                                    aria-hidden
                                    className="size-4 shrink-0 p-0.5"
                                />
                            )}
                            {label}
                            <span className="sr-only">
                                {isMet ? ', listo' : ', falta'}
                            </span>
                        </li>
                    ))}
                </ul>
            </div>

            {isConfirming && (
                <div className="grid animate-in gap-2 duration-300 fade-in slide-in-from-top-2 motion-reduce:animate-none">
                    <Label htmlFor="password_confirmation" required>
                        Confirma la contraseña
                    </Label>
                    <PasswordInput
                        id="password_confirmation"
                        name="password_confirmation"
                        autoComplete="new-password"
                        required
                        value={confirmation}
                        onChange={(event) => {
                            setConfirmation(event.target.value);
                            onEdit();
                        }}
                        onBlur={() => setHasLeftConfirmation(true)}
                        passwordrules={passwordRules}
                        aria-invalid={
                            hasLeftConfirmation &&
                            confirmation !== '' &&
                            !matches
                        }
                    />
                    {confirmation !== '' && matches && (
                        <p
                            role="status"
                            className="flex items-center gap-2 text-sm text-emerald-700 dark:text-emerald-400"
                        >
                            <Check aria-hidden className="size-4 shrink-0" />
                            Las contraseñas coinciden
                        </p>
                    )}
                    {hasLeftConfirmation && confirmation !== '' && !matches && (
                        <InputError
                            role="status"
                            message="Las contraseñas no coinciden"
                        />
                    )}
                </div>
            )}
        </>
    );
}
