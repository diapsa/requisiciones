import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import NewPasswordFields from '@/components/new-password-fields';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { update } from '@/routes/password';

type Props = {
    token: string;
    email: string;
    passwordRules: string;
};

export default function ResetPassword({ token, email, passwordRules }: Props) {
    return (
        <>
            <Head title="Cambia tu contraseña" />

            <Form
                {...update.form()}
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
                            data-test="reset-password-button"
                        >
                            {processing && <Spinner />}
                            Cambiar mi contraseña
                        </Button>
                    </div>
                )}
            </Form>
        </>
    );
}

ResetPassword.layout = ({ email }: Props) => ({
    title: 'Cambia tu contraseña',
    description: `Crea una contraseña nueva para entrar con ${email}.`,
});
