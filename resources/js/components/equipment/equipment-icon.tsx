import { createLucideIcon } from 'lucide-react';

/**
 * The case the equipment travels in. Drawn on the same grid as the Lucide icons.
 */
export const EquipmentIcon = createLucideIcon('equipment', [
    ['path', { d: 'M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2', key: 'handle' }],
    [
        'rect',
        { width: '20', height: '13', x: '2', y: '7', rx: '2', key: 'case' },
    ],
    ['path', { d: 'M2 13h20', key: 'lid' }],
    ['path', { d: 'M8 11v4', key: 'left-latch' }],
    ['path', { d: 'M16 11v4', key: 'right-latch' }],
]);
