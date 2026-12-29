import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import type { StaffRole } from '@/features/staff/types';
import { documentation } from '@/routes';

type Section = {
    id: string;
    title: string;
    /** Leave out to show the section to everyone. */
    roles?: StaffRole[];
    body: ReactNode;
};

function Steps({ children }: { children: ReactNode }) {
    return <ol className="list-decimal space-y-2 pl-5">{children}</ol>;
}

function Points({ children }: { children: ReactNode }) {
    return <ul className="list-disc space-y-2 pl-5">{children}</ul>;
}

function Table({ head, rows }: { head: string[]; rows: string[][] }) {
    return (
        <div className="overflow-x-auto">
            <table className="w-full text-left">
                <thead className="text-muted-foreground">
                    <tr className="border-b">
                        {head.map((title) => (
                            <th
                                key={title}
                                scope="col"
                                className="py-2 pr-4 font-medium"
                            >
                                {title}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody className="divide-y">
                    {rows.map(([name, ...cells]) => (
                        <tr key={name} className="align-top">
                            <th scope="row" className="py-2 pr-4 font-medium">
                                {name}
                            </th>
                            {cells.map((cell) => (
                                <td key={cell} className="py-2 pr-4">
                                    {cell}
                                </td>
                            ))}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

const sections: Section[] = [
    {
        id: 'overview',
        title: 'How the tracker works',
        body: (
            <>
                <p>
                    The tracker records every document an office handles, which
                    office has the paper, and when it is due. The paper still
                    moves by hand. Record each step here when the paper moves.
                </p>
                <Steps>
                    <li>
                        The office that gets the document first logs it and
                        prints its QR label.
                    </li>
                    <li>That office forwards it to the next office.</li>
                    <li>
                        The next office receives it, works on it, and forwards
                        it again if needed.
                    </li>
                    <li>
                        The last office completes it, which closes the record.
                    </li>
                </Steps>
                <p>
                    You can see a document if your office logged it, has it, or
                    was sent it. If a document is recalled before your office
                    receives it, it leaves your list.
                </p>
            </>
        ),
    },
    {
        id: 'account',
        title: 'Sign in and manage your account',
        body: (
            <>
                <Steps>
                    <li>
                        Enter the username and temporary password from your
                        administrator.
                    </li>
                    <li>
                        Set your own password at the first sign-in. Use at least
                        10 characters.
                    </li>
                </Steps>
                <Points>
                    <li>
                        To change your password or turn on two-factor
                        authentication, choose your name at the bottom of the
                        sidebar, then <strong>Settings</strong> and{' '}
                        <strong>Security</strong>.
                    </li>
                    <li>
                        Five wrong passwords lock the account for 15 minutes. An
                        administrator can unlock it sooner.
                    </li>
                    <li>
                        If you forget your password, ask your Office Admin or
                        the System Admin to reset it.
                    </li>
                    <li>
                        On a shared computer, choose your name and then{' '}
                        <strong>Log out</strong> when you finish. The tracker
                        also signs you out after a period without activity.
                    </li>
                </Points>
            </>
        ),
    },
    {
        id: 'log',
        title: 'Log a document',
        body: (
            <>
                <Steps>
                    <li>
                        Open <strong>Document Register</strong> and choose{' '}
                        <strong>Log document</strong>.
                    </li>
                    <li>
                        Enter the subject, origin, received date, document type,
                        and priority. A document from outside the LGU also needs
                        its sender or client.
                    </li>
                    <li>
                        Choose the processing category and check the due date
                        beside it.
                    </li>
                    <li>
                        Add a section, assigned person, lot number, tax
                        declaration number, or remarks if you have them.
                    </li>
                    <li>
                        Choose <strong>Save document</strong>. The tracker
                        assigns the tracking number.
                    </li>
                </Steps>
                <p>
                    The due date counts working days from the day after the
                    received date. It skips weekends and the holidays entered by
                    the System Admin. Priority does not change it.
                </p>
            </>
        ),
    },
    {
        id: 'label',
        title: 'Print and scan the QR label',
        body: (
            <>
                <Steps>
                    <li>
                        Open the document and choose <strong>QR label</strong>.
                    </li>
                    <li>
                        Choose <strong>Print label</strong> and print at actual
                        size.
                    </li>
                    <li>Attach the label to the paper.</li>
                </Steps>
                <p>
                    Scan the label to open the document’s record. You need to
                    sign in, and your office must be able to see the document.
                    If a label is damaged, print it again. The code stays the
                    same.
                </p>
            </>
        ),
    },
    {
        id: 'find',
        title: 'Find a document',
        body: (
            <>
                <p>
                    In <strong>Document Register</strong>, search by tracking
                    number, subject, sender, lot number, tax declaration number,
                    or outside reference. Choose a view or filter, then{' '}
                    <strong>Apply</strong>.
                </p>
                <Table
                    head={['View', 'What it shows']}
                    rows={[
                        [
                            'To receive',
                            'Documents on their way to your office, including your own coming back',
                        ],
                        ['On hand', 'Documents your office has now'],
                        [
                            'Sent and waiting',
                            'Documents another office has yet to receive or confirm',
                        ],
                        ['Assigned to me', 'Documents assigned to you'],
                        ['Overdue', 'Unfinished documents past their due date'],
                    ]}
                />
                <p>
                    Open a document to see where it is now, its details, and its
                    full history.
                </p>
            </>
        ),
    },
    {
        id: 'route',
        title: 'Move a document between offices',
        body: (
            <>
                <p>
                    Open the document. <strong>Where it is now</strong> shows
                    the buttons your office can use at this step.
                </p>
                <Table
                    head={['Button', 'Who uses it', 'When to use it']}
                    rows={[
                        [
                            'Forward',
                            'Office with the document',
                            'You are sending the paper to another office. Your office stays responsible until they receive it.',
                        ],
                        [
                            'Receive',
                            'Office it was sent to',
                            'You have the paper. Your office becomes responsible for it.',
                        ],
                        [
                            'Return',
                            'Office it was sent to, before or after receiving it',
                            'Something is missing or wrong. Choose at least one reason and send the paper back.',
                        ],
                        [
                            'Recall',
                            'Office that sent it',
                            'You took the paper back before the other office received or returned it.',
                        ],
                        [
                            'Confirm return',
                            'Office that sent it',
                            'The returned paper is back with you. You can then correct it and forward it again.',
                        ],
                        [
                            'Complete',
                            'Office with the document',
                            'The work is finished. Choose whether it was released to the client or closed within the LGU.',
                        ],
                    ]}
                />
                <Points>
                    <li>
                        A completed document cannot be reopened. Check it first.
                    </li>
                    <li>
                        Return always goes to the office that last sent you the
                        document. If you already received it, your office stays
                        responsible until that office confirms the return.
                    </li>
                    <li>
                        Forwarding or returning clears the section and assigned
                        person.
                    </li>
                    <li>
                        The System Admin can see every document but cannot move
                        one between offices or complete it.
                    </li>
                </Points>
            </>
        ),
    },
    {
        id: 'assign',
        title: 'Assign a document in your office',
        body: (
            <>
                <Points>
                    <li>
                        Open a document your office has and choose{' '}
                        <strong>Assign</strong> or <strong>Reassign</strong>.
                    </li>
                    <li>
                        To give a document back to a colleague, choose{' '}
                        <strong>Reassign</strong> and explain what is missing in
                        the note.
                    </li>
                </Points>
                <p>
                    Reassigning needs a note, which appears in the document
                    history. Your colleague finds the document under{' '}
                    <strong>Assigned to me</strong>.
                </p>
            </>
        ),
    },
    {
        id: 'correct',
        title: 'Correct a document or its due date',
        body: (
            <>
                <Points>
                    <li>
                        Staff in the office that has the document can choose{' '}
                        <strong>Correct details</strong>.
                    </li>
                    <li>
                        That office’s Office Admin or the System Admin can
                        choose <strong>Adjust due date</strong>.
                    </li>
                </Points>
                <p>
                    Both need a reason. The document history keeps the old and
                    new values. Correcting the received date or category does
                    not change the due date. You cannot make changes while a
                    document is between offices or after it is completed.
                </p>
            </>
        ),
    },
    {
        id: 'offices',
        title: 'Look up an office',
        body: (
            <p>
                Open <strong>Office Directory</strong> and search by office
                name, code, or section.
            </p>
        ),
    },
    {
        id: 'staff',
        title: 'Manage staff accounts',
        roles: ['office_admin', 'system_admin'],
        body: (
            <>
                <Steps>
                    <li>
                        Open <strong>Staff Administration</strong> and choose{' '}
                        <strong>Add staff</strong>.
                    </li>
                    <li>
                        Enter the full name, username, and office. The username
                        cannot be changed later.
                    </li>
                    <li>
                        Choose <strong>Create staff account</strong> and copy
                        the temporary password. It appears only once.
                    </li>
                    <li>Give the password directly to the staff member.</li>
                </Steps>
                <p>
                    Choose <strong>Manage</strong> beside an account to change
                    its details, reset its password, unlock it, or suspend it.
                    Suspend the account when someone leaves. A change of
                    details, a reset, or a suspension signs the person out.
                </p>
                <p>
                    Office Admins manage staff in their own office. The System
                    Admin manages every office and can assign one Office Admin
                    to each.
                </p>
            </>
        ),
    },
    {
        id: 'settings',
        title: 'Set up offices and tracker choices',
        roles: ['system_admin'],
        body: (
            <>
                <Points>
                    <li>
                        <strong>Office Directory</strong>, then{' '}
                        <strong>Manage offices</strong>: add, rename, or retire
                        offices and sections. Codes cannot be changed later.
                        Move active staff and open documents before you retire
                        one.
                    </li>
                    <li>
                        <strong>Tracker Settings</strong>: manage processing
                        categories, holidays, document types, and return
                        reasons.
                    </li>
                </Points>
                <p>
                    Enter approved holidays before staff log documents. A new
                    holiday or day count does not change existing due dates.
                </p>
            </>
        ),
    },
    {
        id: 'audit',
        title: 'Review administrator changes',
        roles: ['system_admin'],
        body: (
            <p>
                Open <strong>Audit Log</strong> to see who changed staff
                accounts, offices, and tracker settings. Filter by area, date,
                or name. Changes to a document appear in that document’s
                history.
            </p>
        ),
    },
    {
        id: 'problems',
        title: 'Common problems',
        body: (
            <dl className="space-y-4">
                {[
                    [
                        'A document is missing from the register',
                        'Choose Clear to remove the filters. If it is still missing, the document may never have been sent to your office, or the sender recalled it.',
                    ],
                    [
                        'A button is missing',
                        'Another office has to act first, the document is completed, or your role cannot do that step. Check “Where it is now”.',
                    ],
                    [
                        '“Someone else changed this document after you opened it”',
                        'Reload the page, check what changed, and try again.',
                    ],
                    [
                        'You forwarded a document to the wrong office',
                        'Get the paper back and choose Recall. If that office already received it, ask them to return it or forward it to the right office.',
                    ],
                    [
                        'A scanned label shows “not found”',
                        'Your office does not have access to that document. Ask the office that has it.',
                    ],
                ].map(([problem, answer]) => (
                    <div key={problem}>
                        <dt className="font-medium">{problem}</dt>
                        <dd className="mt-1">{answer}</dd>
                    </div>
                ))}
            </dl>
        ),
    },
];

export default function Documentation() {
    const role = usePage().props.auth.user.role;
    const visible = sections.filter(
        ({ roles }) => !roles || roles.includes(role),
    );

    return (
        <>
            <Head title="Documentation" />
            <div className="mx-auto w-full max-w-4xl space-y-6 px-4 py-6 sm:px-8 sm:py-8">
                <header className="border-b pb-5">
                    <h1 className="text-3xl font-semibold tracking-tight">
                        Documentation
                    </h1>
                    <p className="mt-2 text-sm text-muted-foreground">
                        How to use the Cortes Document Tracker.
                    </p>
                </header>
                <nav aria-label="Topics">
                    <ul className="grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                        {visible.map(({ id, title }) => (
                            <li key={id}>
                                <a
                                    href={`#${id}`}
                                    className="underline underline-offset-4"
                                >
                                    {title}
                                </a>
                            </li>
                        ))}
                    </ul>
                </nav>
                {visible.map(({ id, title, body }) => (
                    <section
                        key={id}
                        id={id}
                        aria-labelledby={`${id}-title`}
                        className="scroll-mt-4"
                    >
                        <Card className="gap-4">
                            <CardHeader>
                                <h2
                                    id={`${id}-title`}
                                    className="text-lg font-semibold"
                                >
                                    {title}
                                </h2>
                            </CardHeader>
                            <CardContent className="space-y-4 text-sm leading-relaxed">
                                {body}
                            </CardContent>
                        </Card>
                    </section>
                ))}
            </div>
        </>
    );
}

Documentation.layout = {
    breadcrumbs: [{ title: 'Documentation', href: documentation() }],
};
