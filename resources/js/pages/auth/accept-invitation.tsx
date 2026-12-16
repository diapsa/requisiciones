import { Form, Head, Link } from '@inertiajs/react';
import { store } from '@/actions/App/Http/Controllers/InvitationController';
import InputError from '@/components/input-error';
import NewPasswordFields from '@/components/new-password-fields';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';

type Props = {
    token: string;
    email: string;
    userName: string | null;
    isValid: boolean;
    passwordRules: string;
};

/**
 * Where an invited user chooses their password. The link came by email, so choosing it also activates the account.
 */
export default function AcceptInvitation({
    token,
    email,
    isValid,
    passwordRules,
}: Props) {
    if (!isValid) {
        return (
            <>
                <Head title="Invitación no válida" />

                <div className="grid gap-6 text-center">
                    <div className="grid gap-2 text-sm text-muted-foreground">
                        <p className="font-medium text-foreground">
                            Este enlace venció o ya se usó.
                        </p>
                        <p>
                            Si ya configuraste tu contraseña, inicia sesión. Si
                            no, pide al administrador que te reenvíe la
                            invitación.
                        </p>
                    </div>
                    <Button asChild className="w-full">
                        <Link href={login()}>Ir a iniciar sesión</Link>
                    </Button>
                </div>
            </>
        );
    }

    return (
        <>
            <Head title="Activa tu cuenta" />

            <Form
                {...store.form()}
                transform={(data) => ({ ...data, token, email })}
            >
                {({ processing, errors, clearErrors }) => (
                    <div className="grid gap-6">
                        {/* Not shown, but password managers need it to save the password for the right account. */}
                        <input
                            type="email"
                            name="email"
                            autoComplete="username"
                            value={email}
                            readOnly
                            hidden
                        />
                        <InputError role="alert" message={errors.email} />

                        <NewPasswordFields
                            passwordRules={passwordRules}
                            error={errors.password}
                            onEdit={() => clearErrors('password')}
                        />

                        <Button
                            type="submit"
                            className="mt-2 w-full"
                            disabled={processing}
                        >
                            {processing && <Spinner />}
                            Activar mi cuenta
                        </Button>
                    </div>
                )}
            </Form>
        </>
    );
}

AcceptInvitation.layout = ({ userName, email, isValid }: Props) => ({
    title: userName ? `Hola, ${userName}` : 'Activa tu cuenta',
    description: isValid
        ? `Crea la contraseña con la que vas a entrar con ${email}.`
        : 'No pudimos abrir tu invitación.',
});
