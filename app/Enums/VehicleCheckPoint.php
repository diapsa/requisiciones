<?php

namespace App\Enums;

/**
 * The 17 points checked on a vehicle before a trip (docs/reglas-de-negocio.md#revisión-del-vehículo).
 * The order of the cases is the order shown in the checklist, grouped by section.
 */
enum VehicleCheckPoint: string
{
    case Brakes = 'brakes';
    case Lights = 'lights';
    case Tires = 'tires';
    case SpareTire = 'spare_tire';
    case Suspension = 'suspension';
    case EngineOil = 'engine_oil';
    case Coolant = 'coolant';
    case TransmissionFluid = 'transmission_fluid';
    case FluidLeaks = 'fluid_leaks';
    case EngineBelts = 'engine_belts';
    case HosesClamps = 'hoses_clamps';
    case SparkPlugsFilters = 'spark_plugs_filters';
    case Battery = 'battery';
    case Wipers = 'wipers';
    case AirConditioning = 'air_conditioning';
    case JackLugWrench = 'jack_lug_wrench';
    case EmergencyKitRoute = 'emergency_kit_route';

    /**
     * Name shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Brakes => 'Frenos y nivel de líquido de frenos',
            self::Lights => 'Luces delanteras, traseras, direccionales y de freno',
            self::Tires => 'Presión y desgaste de los neumáticos',
            self::SpareTire => 'Llanta de refacción',
            self::Suspension => 'Suspensión y amortiguadores',
            self::EngineOil => 'Nivel y estado del aceite del motor',
            self::Coolant => 'Nivel de líquido refrigerante',
            self::TransmissionFluid => 'Nivel de líquido de transmisión',
            self::FluidLeaks => 'Posibles fugas de líquidos',
            self::EngineBelts => 'Estado de las bandas del motor',
            self::HosesClamps => 'Mangueras y abrazaderas',
            self::SparkPlugsFilters => 'Bujías, cables y filtros',
            self::Battery => 'Batería y estado de los bornes',
            self::Wipers => 'Limpiaparabrisas y líquido limpiaparabrisas',
            self::AirConditioning => 'Aire acondicionado y climatización',
            self::JackLugWrench => 'Gato hidráulico y llave de cruz',
            self::EmergencyKitRoute => 'Kit de emergencia y planificación de ruta',
        };
    }

    /**
     * Section of the checklist the point belongs to, so the phone shows short groups instead of one long list.
     */
    public function group(): string
    {
        return match ($this) {
            self::Brakes, self::Lights, self::Tires, self::SpareTire, self::Suspension => 'Seguridad',
            self::EngineOil, self::Coolant, self::TransmissionFluid, self::FluidLeaks, self::EngineBelts, self::HosesClamps, self::SparkPlugsFilters => 'Motor y fluidos',
            self::Battery, self::Wipers, self::AirConditioning => 'Eléctrico y confort',
            self::JackLugWrench, self::EmergencyKitRoute => 'Equipo y ruta',
        };
    }

    /**
     * The points in checklist order: [['value' => 'brakes', 'label' => 'Frenos y ...', 'group' => 'Seguridad'], ...].
     *
     * @return list<array{value: string, label: string, group: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $point): array => ['value' => $point->value, 'label' => $point->label(), 'group' => $point->group()],
            self::cases(),
        );
    }
}
