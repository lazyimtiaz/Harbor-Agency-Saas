import { Link, usePage } from '@inertiajs/react';
import { Briefcase, ChartNoAxesColumn, CreditCard, FolderKanban, LayoutGrid, Receipt, Users } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { TeamSwitcher } from '@/components/team-switcher';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

export function AppSidebar() {
    const page = usePage();
    const slug = page.props.currentTeam?.slug;
    const role = page.props.currentTeam?.role;
    const dashboardUrl = slug ? dashboard(slug) : '/';

    const canManageClients = role === 'owner' || role === 'admin';
    const mainNavItems: NavItem[] =
        role === 'client' && slug
            ? [{ title: 'Portal', href: `/${slug}/portal`, icon: Briefcase }]
            : [
                  { title: 'Dashboard', href: dashboardUrl, icon: LayoutGrid },
                  ...(slug
                      ? [
                            ...(canManageClients
                                ? [{ title: 'Clients', href: `/${slug}/clients`, icon: Users }]
                                : []),
                            { title: 'Projects', href: `/${slug}/projects`, icon: FolderKanban },
                            ...(canManageClients
                                ? [
                                      { title: 'Invoices', href: `/${slug}/invoices`, icon: Receipt },
                                      { title: 'Analytics', href: `/${slug}/analytics`, icon: ChartNoAxesColumn },
                                  ]
                                : []),
                            ...(role === 'owner'
                                ? [{ title: 'Billing', href: `/${slug}/billing`, icon: CreditCard }]
                                : []),
                        ]
                      : []),
              ];

    const footerNavItems: NavItem[] = [];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboardUrl} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <TeamSwitcher />
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
