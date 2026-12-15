import { Link, router, usePage } from '@inertiajs/react';
import {
    Building2,
    CarFront,
    ChartColumn,
    ChevronRight,
    CircleDollarSign,
    ClipboardCheck,
    ClipboardList,
    FolderKanban,
    House,
    Landmark,
    MapPin,
    ReceiptText,
    Tags,
    Users,
    Wallet,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import { SidebarLogo } from '@/components/app-logo';
import { EquipmentIcon } from '@/components/equipment/equipment-icon';
import { NavFooter } from '@/components/nav-footer';
import { NavMain, NavMainItem } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { dashboard } from '@/routes';
import { index as authorizationsIndex } from '@/routes/authorizations';
import { index as balancesIndex } from '@/routes/balances';
import { index as bankAccountsIndex } from '@/routes/bank-accounts';
import { index as businessUnitsIndex } from '@/routes/business-units';
import { index as departmentsIndex } from '@/routes/departments';
import { index as equipmentIndex } from '@/routes/equipment';
import { index as expenseRatesIndex } from '@/routes/expense-rates';
import { index as expenseReportsIndex } from '@/routes/expense-reports';
import { index as expenseTypesIndex } from '@/routes/expense-types';
import { index as projectsIndex } from '@/routes/projects';
import { index as reportsIndex } from '@/routes/reports';
import { index as requisitionsIndex } from '@/routes/requisitions';
import { index as usersIndex } from '@/routes/users';
import { index as vehiclesIndex } from '@/routes/vehicles';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Panel',
        href: dashboard(),
        icon: House,
    },
];

const requisitionsNavItem: NavItem = {
    title: 'Requisiciones',
    href: requisitionsIndex(),
    icon: ClipboardList,
};

const authorizationsNavItem: NavItem = {
    title: 'Autorizaciones',
    href: authorizationsIndex(),
    icon: ClipboardCheck,
};

const expenseReportsNavItem: NavItem = {
    title: 'Comprobaciones',
    href: expenseReportsIndex(),
    icon: ReceiptText,
};

const balancesNavItem: NavItem = {
    title: 'Depósitos y saldos',
    href: balancesIndex(),
    icon: Wallet,
};

const reportsNavItem: NavItem = {
    title: 'Reportes',
    href: reportsIndex(),
    icon: ChartColumn,
};

const catalogNavItems: NavItem[] = [
    {
        title: 'Departamentos',
        href: departmentsIndex(),
        icon: Building2,
    },
    {
        title: 'Unidades de negocio',
        href: businessUnitsIndex(),
        icon: MapPin,
    },
    {
        title: 'Proyectos',
        href: projectsIndex(),
        icon: FolderKanban,
    },
    {
        title: 'Tipos de gasto',
        href: expenseTypesIndex(),
        icon: Tags,
    },
    {
        title: 'Tarifas de gasto',
        href: expenseRatesIndex(),
        icon: CircleDollarSign,
    },
    {
        title: 'Cuentas bancarias',
        href: bankAccountsIndex(),
        icon: Landmark,
    },
];

const vehiclesNavItem: NavItem = {
    title: 'Vehículos',
    href: vehiclesIndex(),
    icon: CarFront,
};

const equipmentNavItem: NavItem = {
    title: 'Equipos',
    href: equipmentIndex(),
    icon: EquipmentIcon,
};

const usersNavItem: NavItem = {
    title: 'Usuarios',
    href: usersIndex(),
    icon: Users,
};

const footerNavItems: NavItem[] = [];

export function AppSidebar() {
    const { auth } = usePage().props;
    const { setOpenMobile } = useSidebar();

    useEffect(() => {
        const closeMobileSidebar = () => setOpenMobile(false);
        const removeNavigateListener = router.on(
            'navigate',
            closeMobileSidebar,
        );
        const removeSuccessListener = router.on('success', closeMobileSidebar);

        return () => {
            removeNavigateListener();
            removeSuccessListener();
        };
    }, [setOpenMobile]);

    const canManageCatalogs = auth.permissions.includes('manage catalogs');
    const canManageUsers = auth.permissions.includes('manage users');
    const canCreateRequisitions = auth.permissions.includes(
        'create requisitions',
    );
    const canReviewExpenseReports =
        auth.permissions.includes('view all requisitions') &&
        (auth.permissions.includes('approve team expense reports') ||
            auth.permissions.includes('review expense reports'));
    const canAuthorize =
        auth.permissions.includes('approve team requisitions') ||
        auth.permissions.includes('approve requisitions') ||
        canReviewExpenseReports;

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link
                                href={dashboard()}
                                prefetch
                                aria-label="DAP, gestión de requisiciones. Ir al panel"
                                className="h-auto group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:p-0!"
                            >
                                <SidebarLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} label="General" />
                <SidebarGroup className="px-2 py-0">
                    <SidebarGroupLabel>Operación</SidebarGroupLabel>
                    <SidebarMenu>
                        {canCreateRequisitions && (
                            <NavMainItem item={requisitionsNavItem} />
                        )}
                        {canAuthorize && (
                            <NavMainItem item={authorizationsNavItem} />
                        )}
                        {auth.permissions.includes(
                            'create expense reports',
                        ) && <NavMainItem item={expenseReportsNavItem} />}
                        {auth.permissions.includes('close settlements') && (
                            <NavMainItem item={balancesNavItem} />
                        )}
                        {auth.permissions.includes(
                            'manage vehicle maintenances',
                        ) && <NavMainItem item={vehiclesNavItem} />}
                        {auth.permissions.includes('manage equipment') && (
                            <NavMainItem item={equipmentNavItem} />
                        )}
                        {auth.permissions.includes('view reports') && (
                            <NavMainItem item={reportsNavItem} />
                        )}
                    </SidebarMenu>
                </SidebarGroup>
                {canManageCatalogs && <NavCatalogs />}
                {canManageUsers && (
                    <NavMain items={[usersNavItem]} label="Administración" />
                )}
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}

/**
 * Catalogs get their own section, separate from daily operation and from user administration.
 * Its title folds the list; with the sidebar reduced to icons, every catalog icon stays visible.
 */
function NavCatalogs() {
    const { isCurrentUrl } = useCurrentUrl();
    const { isMobile, state } = useSidebar();
    const hasActiveCatalog = catalogNavItems.some((item) =>
        isCurrentUrl(item.href),
    );
    const [catalogsOpen, setCatalogsOpen] = useState(hasActiveCatalog);
    const isIconSidebar = !isMobile && state === 'collapsed';

    return (
        <Collapsible
            asChild
            open={catalogsOpen || isIconSidebar}
            onOpenChange={setCatalogsOpen}
        >
            <SidebarGroup className="px-2 py-0">
                <SidebarGroupLabel asChild>
                    <CollapsibleTrigger className="group/catalogs-trigger w-full hover:bg-sidebar-accent hover:text-sidebar-accent-foreground">
                        Catálogos
                        <ChevronRight className="ml-auto transition-transform group-data-[state=open]/catalogs-trigger:rotate-90" />
                    </CollapsibleTrigger>
                </SidebarGroupLabel>
                <CollapsibleContent>
                    <SidebarMenu>
                        {catalogNavItems.map((item) => (
                            <NavMainItem key={item.title} item={item} />
                        ))}
                    </SidebarMenu>
                </CollapsibleContent>
            </SidebarGroup>
        </Collapsible>
    );
}
