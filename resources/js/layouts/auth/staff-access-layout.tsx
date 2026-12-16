import { Landmark, LockKeyhole } from 'lucide-react';
import type { ReactNode } from 'react';
import '../../../css/staff-access.css';

export default function StaffAccessLayout({
    children,
}: {
    children: ReactNode;
}) {
    return (
        <div className="staff-access">
            <aside className="staff-access__identity">
                <div className="staff-access__brand">
                    <div className="staff-access__mark">
                        <Landmark aria-hidden="true" />
                    </div>
                    <div>
                        <p>Municipality of Cortes</p>
                        <span>Province of Bohol</span>
                    </div>
                </div>

                <div className="staff-access__intro">
                    <p className="staff-access__name">
                        Municipal <br />
                        Document Tracker
                    </p>
                    <p className="staff-access__summary">
                        Register, route, and receive official documents across
                        municipal offices.
                    </p>
                </div>

                <div className="staff-access__network">
                    <LockKeyhole aria-hidden="true" />
                    <span>Municipal network · Authorized personnel only</span>
                </div>
            </aside>

            <main className="staff-access__main">{children}</main>
        </div>
    );
}
