import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import { Head, useForm } from '@inertiajs/react';
import { PageProps } from '@/types';

type Props = PageProps & {
    enabled: boolean;
    pending: boolean;
    qrSvg?: string | null;
    recoveryCodes?: string[] | null;
};

export default function TwoFactorEdit({ auth, enabled, pending, qrSvg, recoveryCodes }: Props) {
    const setupForm = useForm({});
    const confirmForm = useForm({ code: '' });
    const disableForm = useForm({});

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={<h2 className="font-semibold text-xl text-gray-800 dark:text-gray-100 leading-tight">Two-Factor Authentication</h2>}
        >
            <Head title="Two-Factor Authentication" />

            <div className="py-12">
                <div className="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">
                    <div className="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                        <div className="p-6 text-gray-900 dark:text-gray-100 space-y-4">
                            <div className="text-sm text-gray-600 dark:text-gray-300">
                                Status:{' '}
                                <span className="font-medium">
                                    {enabled ? 'Enabled' : pending ? 'Pending confirmation' : 'Disabled'}
                                </span>
                            </div>

                            {!enabled && (
                                <div className="flex gap-2">
                                    <PrimaryButton
                                        disabled={setupForm.processing}
                                        onClick={() => setupForm.post(route('two-factor.store'))}
                                    >
                                        {pending ? 'Regenerate setup' : 'Enable 2FA'}
                                    </PrimaryButton>
                                </div>
                            )}

                            {qrSvg && (
                                <div className="space-y-3">
                                    <div className="text-sm text-gray-600 dark:text-gray-300">
                                        Scan this QR code with Google Authenticator, 1Password, Authy, etc.
                                    </div>
                                    <div
                                        className="inline-block rounded bg-white p-3"
                                        // `getQRCodeInline()` returns a safe <img ...> string (data URI).
                                        dangerouslySetInnerHTML={{ __html: qrSvg }}
                                    />
                                </div>
                            )}

                            {recoveryCodes && recoveryCodes.length > 0 && (
                                <div className="space-y-2">
                                    <div className="text-sm font-medium">Recovery codes (store these securely):</div>
                                    <ul className="grid grid-cols-1 sm:grid-cols-2 gap-2 text-sm font-mono">
                                        {recoveryCodes.map((c) => (
                                            <li key={c} className="rounded bg-gray-100 dark:bg-gray-900 px-2 py-1">
                                                {c}
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            )}

                            {pending && (
                                <form
                                    className="mt-6 space-y-4"
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        confirmForm.post(route('two-factor.confirm'));
                                    }}
                                >
                                    <div>
                                        <InputLabel htmlFor="code" value="Authentication code" />
                                        <TextInput
                                            id="code"
                                            type="text"
                                            name="code"
                                            value={confirmForm.data.code}
                                            className="mt-1 block w-full"
                                            onChange={(e) => confirmForm.setData('code', e.target.value)}
                                            autoComplete="one-time-code"
                                        />
                                        <InputError message={confirmForm.errors.code} className="mt-2" />
                                    </div>

                                    <PrimaryButton disabled={confirmForm.processing}>Confirm</PrimaryButton>
                                </form>
                            )}

                            {enabled && (
                                <div className="pt-4">
                                    <SecondaryButton
                                        disabled={disableForm.processing}
                                        onClick={() => disableForm.delete(route('two-factor.destroy'))}
                                    >
                                        Disable 2FA
                                    </SecondaryButton>
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

