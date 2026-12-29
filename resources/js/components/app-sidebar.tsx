import { Link, usePage } from '@inertiajs/react';
import {
    BookOpen,
    Files,
    Info,
    Landmark,
    LayoutGrid,
    ScrollText,
    SlidersHorizontal,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import BagongPilipinasLogo from '@/components/bagong-pilipinas-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { about, dashboard, documentation } from '@/routes';
import { index as auditLog } from '@/routes/audit';
import { index as trackerSettings } from '@/routes/configuration';
import { index as officeDirectory } from '@/routes/directory';
import { index as documentRegister } from '@/routes/documents';
import { index as staffAdministration } from '@/routes/staff';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Office Directory',
        href: officeDirectory(),
        icon: Landmark,
    },
    {
        title: 'Document Register',
        href: documentRegister(),
        icon: Files,
    },
];

const administratorNavItems: NavItem[] = [
    {
        title: 'Tracker Settings',
        href: trackerSettings(),
        icon: SlidersHorizontal,
    },
    {
        title: 'Audit Log',
        href: auditLog(),
        icon: ScrollText,
    },
];

const helpNavItems: NavItem[] = [
    {
        title: 'Documentation',
        href: documentation(),
        icon: BookOpen,
    },
    {
        title: 'About',
        href: about(),
        icon: Info,
    },
];

export function AppSidebar() {
    const role = usePage().props.auth.user?.role;
    const items =
        role === 'office_admin' || role === 'system_admin'
            ? [
                  ...mainNavItems,
                  {
                      title: 'Staff Administration',
                      href: staffAdministration(),
                      icon: Users,
                  },
                  ...(role === 'system_admin' ? administratorNavItems : []),
              ]
            : mainNavItems;

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={[...items, ...helpNavItems]} />
            </SidebarContent>

            <SidebarFooter>
                <div className="flex justify-center pb-2 group-data-[collapsible=icon]:hidden">
                    <BagongPilipinasLogo className="h-20 w-auto dark:hidden" />
                    <BagongPilipinasLogo
                        onDark
                        className="hidden h-20 w-auto dark:block"
                    />
                </div>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
