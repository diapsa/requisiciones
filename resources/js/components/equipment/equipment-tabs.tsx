import { TriangleAlert } from 'lucide-react';
import { EquipmentIcon } from '@/components/equipment/equipment-icon';
import { PageTabs } from '@/components/page-tabs';
import { index, pending } from '@/routes/equipment';

/**
 * The pages of the equipment, as tabs.
 */
export function EquipmentTabs() {
    return (
        <PageTabs
            label="Equipos"
            tabs={[
                { title: 'Equipos', href: index(), icon: EquipmentIcon },
                { title: 'Pendientes', href: pending(), icon: TriangleAlert },
            ]}
        />
    );
}
