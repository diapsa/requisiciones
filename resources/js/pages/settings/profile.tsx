import { Form, Head, router, usePage } from '@inertiajs/react';
import { Link } from '@inertiajs/react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import SignatureController from '@/actions/App/Http/Controllers/Settings/SignatureController';
import DeleteUser from '@/components/delete-user';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';
import type { Auth } from '@/types';
import { send } from '@/routes/verification';

type PageProps = {
    auth: Auth;
};

export default function Profile({
    mustVerifyEmail,
    status,
    signatureVersion,
}: {
    mustVerifyEmail: boolean;
    status?: string;
    /** Changes with each new signature, so the preview never shows the previous one; null without one. */
    signatureVersion: string | null;
}) {
    const { auth } = usePage<PageProps>().props;

    return (
        <>
            <Head title="Profile settings" />

            <h1 className="sr-only">Perfil</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Profile"
                    description="Update your name and email address"
                />

                <Form
                    {...ProfileController.update.form()}
                    options={{
                        preserveScroll: true,
                    }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name" required>
                                    Name
                                </Label>

                                <Input
                                    id="name"
                                    className="mt-1 block w-full"
                                    defaultValue={auth.user.name}
                                    name="name"
                                    required
                                    autoComplete="name"
                                    placeholder="Full name"
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.name}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email" required>
                                    Email address
                                </Label>

                                <Input
                                    id="email"
                                    type="email"
                                    className="mt-1 block w-full"
                                    defaultValue={auth.user.email}
                                    name="email"
                                    required
                                    autoComplete="username"
                                    placeholder="Email address"
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.email}
                                />
                            </div>

                            {mustVerifyEmail &&
                                auth.user.email_verified_at === null && (
                                    <div>
                                        <p className="-mt-4 text-sm text-muted-foreground">
                                            Your email address is unverified.{' '}
                                            <Link
                                                href={send()}
                                                as="button"
                                                className="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                                            >
                                                Click here to re-send the
                                                verification email.
                                            </Link>
                                        </p>

                                        {status ===
                                            'verification-link-sent' && (
                                            <div className="mt-2 text-sm font-medium text-green-600">
                                                A new verification link has been
                                                sent to your email address.
                                            </div>
                                        )}
                                    </div>
                                )}

                            <div className="flex items-center gap-4">
                                <Button
                                    disabled={processing}
                                    data-test="update-profile-button"
                                >
                                    Save
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>

            <SignatureSettings version={signatureVersion} />

            <DeleteUser />
        </>
    );
}

/**
 * The image of the signature that the PDF prints once the user sends or authorizes.
 */
function SignatureSettings({ version }: { version: string | null }) {
    return (
        <div className="space-y-6">
            <Heading
                variant="small"
                title="Firma"
                description="Se imprime en el PDF de las requisiciones y comprobaciones que envías o autorizas."
            />

            <div className="flex h-28 items-center justify-center rounded-md border bg-white p-3">
                {version ? (
                    <img
                        src={`${SignatureController.show.url()}?v=${version}`}
                        alt="Tu firma"
                        className="max-h-full max-w-full object-contain"
                    />
                ) : (
                    <p className="text-sm text-neutral-500">
                        Todavía no subes tu firma.
                    </p>
                )}
            </div>

            <Form
                {...SignatureController.update.form()}
                options={{ preserveScroll: true }}
                resetOnSuccess
                className="space-y-4"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <Label htmlFor="signature" required>
                                {version ? 'Cambiar firma' : 'Subir firma'}
                            </Label>
                            <Input
                                id="signature"
                                name="signature"
                                type="file"
                                accept=".png,.jpg,.jpeg"
                                required
                                disabled={processing}
                            />
                            <p className="text-xs text-muted-foreground">
                                PNG con fondo transparente o blanco, de hasta 2
                                MB.
                            </p>
                            <InputError message={errors.signature} />
                        </div>

                        <div className="flex flex-wrap items-center gap-3">
                            <Button disabled={processing}>Guardar firma</Button>
                            {version && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    disabled={processing}
                                    onClick={() =>
                                        router.delete(
                                            SignatureController.destroy.url(),
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    Quitar firma
                                </Button>
                            )}
                        </div>
                    </>
                )}
            </Form>
        </div>
    );
}

Profile.layout = {
    breadcrumbs: [
        {
            title: 'Profile settings',
            href: edit(),
        },
    ],
};
