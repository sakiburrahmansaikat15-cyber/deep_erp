import GuestLayout from '@/Layouts/GuestLayout';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { Head, useForm } from '@inertiajs/react';

export default function TwoFactorChallenge({ enabled }: { enabled: boolean }) {
    const { data, setData, post, processing, errors } = useForm({
        code: '',
    });

    return (
        <GuestLayout>
            <Head title="Two-Factor Challenge" />

            <div className="mb-4 text-sm text-gray-600 dark:text-gray-300">
                {enabled
                    ? 'Enter the 6-digit code from your authenticator app.'
                    : 'Two-factor authentication is not enabled for this account.'}
            </div>

            {enabled && (
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        post(route('two-factor.challenge.store'));
                    }}
                >
                    <div>
                        <InputLabel htmlFor="code" value="Authentication code" />

                        <TextInput
                            id="code"
                            type="text"
                            name="code"
                            value={data.code}
                            className="mt-1 block w-full"
                            autoComplete="one-time-code"
                            onChange={(e) => setData('code', e.target.value)}
                            autoFocus
                        />

                        <InputError message={errors.code} className="mt-2" />
                    </div>

                    <div className="mt-4 flex items-center justify-end">
                        <PrimaryButton className="ms-4" disabled={processing}>
                            Verify
                        </PrimaryButton>
                    </div>
                </form>
            )}
        </GuestLayout>
    );
}

