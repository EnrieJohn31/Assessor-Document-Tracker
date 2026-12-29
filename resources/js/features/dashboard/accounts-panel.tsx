import { Link } from '@inertiajs/react';
import { Panel, rowStyle } from '@/features/dashboard/panel';
import type { AccountsSummary } from '@/features/dashboard/types';
import { cn } from '@/lib/utils';
import { edit, index } from '@/routes/staff';

const problems: Record<
    AccountsSummary['accounts'][number]['problem'],
    string
> = {
    locked: 'Locked',
    no_office: 'Office not assigned',
    temporary_password: 'Password change required',
};

export function AccountsPanel({ total, accounts }: AccountsSummary) {
    if (total === 0) {
        return null;
    }

    return (
        <Panel
            title="Accounts needing help"
            footer={
                total > accounts.length
                    ? {
                          label: `Show all ${total}`,
                          href: index({ query: { needs_help: 1 } }),
                      }
                    : null
            }
        >
            <ul className="divide-y">
                {accounts.map(({ id, name, office, problem }) => (
                    <li key={id}>
                        <Link
                            href={edit(id)}
                            className={cn(
                                rowStyle,
                                'block px-4 py-2.5 text-sm sm:px-5',
                            )}
                        >
                            <span className="block font-medium break-words">
                                {name}
                            </span>
                            <span className="text-muted-foreground">
                                {problems[problem]}
                                {office && ` · ${office}`}
                            </span>
                        </Link>
                    </li>
                ))}
            </ul>
        </Panel>
    );
}
