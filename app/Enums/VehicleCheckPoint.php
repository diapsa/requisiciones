<?php

namespace App\Enums;

/**
 * The 17 points checked on a vehicle before a trip (docs/reglas-de-negocio.md#revisión-del-vehículo).
 * The order of the cases is the order shown in the checklist.
 */
enum VehicleCheckPoint: string
{
    case Brakes = 'brakes';
    case Lights = 'lights';
    case EngineOil = 'engine_oil';
    case Coolant = 'coolant';
    case Wipers = 'wipers';
    case Battery = 'battery';
    case SparkPlugsFilters = 'spark_plugs_filters';
    case HosesClamps = 'hoses_clamps';
    case Suspension = 'suspension';
    case AirConditioning = 'air_conditioning';
    case EmergencyKitRoute = 'emergency_kit_route';
    case Tires = 'tires';
    case SpareTire = 'spare_tire';
    case JackLugWrench = 'jack_lug_wrench';
    case EngineBelts = 'engine_belts';
    case TransmissionFluid = 'transmission_fluid';
    case FluidLeaks = 'fluid_leaks';

    /**
     * Name shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Brakes => 'Frenos y nivel de líquido de frenos',
            self::Lights => 'Luces delanteras, traseras, direccionales y de freno',
            self::EngineOil => 'Nivel y estado del aceite del motor',
            self::Coolant => 'Nivel de líquido refrigerante',
            self::Wipers => 'Limpiaparabrisas y líquido limpiaparabrisas',
            self::Battery => 'Batería y estado de los bornes',
            self::SparkPlugsFilters => 'Bujías, cables y filtros',
            self::HosesClamps => 'Mangueras y abrazaderas',
            self::Suspension => 'Suspensión y amortiguadores',
            self::AirConditioning => 'Aire acondicionado y climatización',
            self::EmergencyKitRoute => 'Kit de emergencia y planificación de ruta',
            self::Tires => 'Presión y desgaste de los neumáticos',
            self::SpareTire => 'Llanta de refacción',
            self::JackLugWrench => 'Gato hidráulico y llave de cruz',
            self::EngineBelts => 'Estado de las bandas del motor',
            self::TransmissionFluid => 'Nivel de líquido de transmisión',
            self::FluidLeaks => 'Posibles fugas de líquidos',
        };
    }

    /**
     * The points in checklist order: [['value' => 'brakes', 'label' => 'Frenos y nivel de líquido de frenos'], ...].
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $point): array => ['value' => $point->value, 'label' => $point->label()],
            self::cases(),
        );
    }
}
