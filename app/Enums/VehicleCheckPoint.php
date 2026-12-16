<?php

namespace App\Enums;

/**
 * The points checked on a vehicle before a trip (docs/reglas-de-negocio.md#revisión-del-vehículo).
 * The order of the cases is the order shown in the checklist, grouped by section.
 */
enum VehicleCheckPoint: string
{
    case RegistrationCard = 'registration_card';
    case InsurancePolicy = 'insurance_policy';
    case EmissionsCertificate = 'emissions_certificate';
    case SpareTire = 'spare_tire';
    case Jack = 'jack';
    case LugWrench = 'lug_wrench';
    case WarningTriangles = 'warning_triangles';
    case JumperCables = 'jumper_cables';
    case FireExtinguisher = 'fire_extinguisher';
    case FirstAidKit = 'first_aid_kit';
    case Brakes = 'brakes';
    case Lights = 'lights';
    case Tires = 'tires';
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
    case PlannedRoute = 'planned_route';

    /**
     * Name shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::RegistrationCard => 'Tarjeta de circulación',
            self::InsurancePolicy => 'Póliza de seguro vigente',
            self::EmissionsCertificate => 'Verificación vigente',
            self::SpareTire => 'Llanta de refacción',
            self::Jack => 'Gato',
            self::LugWrench => 'Llave de cruz',
            self::WarningTriangles => 'Triángulos de seguridad',
            self::JumperCables => 'Cables pasacorriente',
            self::FireExtinguisher => 'Extintor',
            self::FirstAidKit => 'Botiquín',
            self::Brakes => 'Frenos y nivel de líquido de frenos',
            self::Lights => 'Luces delanteras, traseras, direccionales y de freno',
            self::Tires => 'Presión y desgaste de los neumáticos',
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
            self::PlannedRoute => 'Ruta planeada',
        };
    }

    /**
     * Section of the checklist the point belongs to, so the phone shows short groups instead of one long list.
     */
    public function group(): string
    {
        return match ($this) {
            self::RegistrationCard, self::InsurancePolicy, self::EmissionsCertificate => 'Documentos',
            self::SpareTire, self::Jack, self::LugWrench, self::WarningTriangles, self::JumperCables, self::FireExtinguisher, self::FirstAidKit => 'Equipo a bordo',
            self::Brakes, self::Lights, self::Tires, self::Suspension => 'Seguridad',
            self::EngineOil, self::Coolant, self::TransmissionFluid, self::FluidLeaks, self::EngineBelts, self::HosesClamps, self::SparkPlugsFilters => 'Motor y fluidos',
            self::Battery, self::Wipers, self::AirConditioning => 'Eléctrico y confort',
            self::PlannedRoute => 'Ruta',
        };
    }

    /**
     * Whether the point asks if something is in the vehicle (documents and equipment) instead of its condition.
     */
    public function isCarried(): bool
    {
        return in_array($this->group(), ['Documentos', 'Equipo a bordo'], true);
    }

    /**
     * Whether the checklist still asks about the point. What the vehicle carries is now checked with its inventory and
     * the planned route says nothing about the vehicle; the inspections filled in before keep those points.
     */
    public function isAsked(): bool
    {
        return ! $this->isInventory() && $this !== self::PlannedRoute;
    }

    /**
     * The points the checklist asks about.
     *
     * @return list<self>
     */
    public static function asked(): array
    {
        return array_values(array_filter(self::cases(), fn (self $point): bool => $point->isAsked()));
    }

    /**
     * What a new vehicle's inventory starts with.
     *
     * @return list<self>
     */
    public static function inventory(): array
    {
        return array_values(array_filter(self::cases(), fn (self $point): bool => $point->isInventory()));
    }

    public function isInventory(): bool
    {
        return $this->group() === 'Equipo a bordo';
    }

    /**
     * The points in checklist order: [['value' => 'jack', 'label' => 'Gato', 'group' => 'Equipo a bordo', 'is_carried' => true, 'is_asked' => false], ...].
     *
     * @return list<array{value: string, label: string, group: string, is_carried: bool, is_asked: bool}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $point): array => ['value' => $point->value, 'label' => $point->label(), 'group' => $point->group(), 'is_carried' => $point->isCarried(), 'is_asked' => $point->isAsked()],
            self::cases(),
        );
    }
}
