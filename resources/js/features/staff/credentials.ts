export type Credentials = { username: string; temporary_password: string };

type CredentialResult =
    | { credentials: Credentials; errors?: never }
    | { credentials?: never; errors: Record<string, string> };

export async function requestCredentials(
    url: string,
    data?: object,
): Promise<CredentialResult> {
    const csrfCookie = document.cookie
        .split('; ')
        .find((entry) => entry.startsWith('XSRF-TOKEN='));
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': csrfCookie
                ? decodeURIComponent(csrfCookie.slice('XSRF-TOKEN='.length))
                : '',
        },
        body: JSON.stringify(data ?? {}),
        cache: 'no-store',
    });

    if (response.ok && !response.redirected) {
        return { credentials: await response.json() };
    }

    if (response.status === 422) {
        const payload = (await response.json()) as {
            errors: Record<string, string[]>;
        };

        return {
            errors: Object.fromEntries(
                Object.entries(payload.errors).map(([field, messages]) => [
                    field,
                    messages[0],
                ]),
            ),
        };
    }

    return {
        errors: {
            profile:
                response.redirected ||
                response.status === 401 ||
                response.status === 419
                    ? 'Your session expired. Sign in again before continuing.'
                    : 'This action could not be completed. Refresh the page and check your access.',
        },
    };
}
