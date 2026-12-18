<?php

namespace App\Enums;

/**
 * The photos of the vehicle the inspection asks for when it leaves and when it comes back, the way an insurer asks for
 * them (docs/reglas-de-negocio.md#revisión-del-vehículo). The order of the cases is the order shown on the screen.
 * Damage photos are optional and there may be several; the rest are one each and required.
 */
enum VehicleShot: string
{
    case Front = 'front';
    case Rear = 'rear';
    case RightSide = 'right_side';
    case LeftSide = 'left_side';
    case InstrumentPanel = 'instrument_panel';
    case Dashboard = 'dashboard';
    case Trunk = 'trunk';
    case Engine = 'engine';
    case Damage = 'damage';

    /**
     * Name shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Front => 'Delantera',
            self::Rear => 'Posterior',
            self::RightSide => 'Lateral derecha',
            self::LeftSide => 'Lateral izquierda',
            self::InstrumentPanel => 'Panel (vehículo encendido)',
            self::Dashboard => 'Tablero',
            self::Trunk => 'Cajuela',
            self::Engine => 'Motor',
            self::Damage => 'Daño',
        };
    }

    /**
     * How to take it, under its name.
     */
    public function hint(): string
    {
        return match ($this) {
            self::Front => 'De frente, a unos 3 metros; que se vean las placas.',
            self::Rear => 'Por detrás, a unos 3 metros; que se vean las placas.',
            self::RightSide => 'Todo el costado derecho, de defensa a defensa.',
            self::LeftSide => 'Todo el costado izquierdo, de defensa a defensa.',
            self::InstrumentPanel => 'Con el motor encendido: kilometraje, combustible y testigos.',
            self::Dashboard => 'El tablero y el interior del frente.',
            self::Trunk => 'La cajuela o la caja abierta.',
            self::Engine => 'Con el cofre abierto.',
            self::Damage => 'Acércate para que se vea bien el daño.',
        };
    }

    /**
     * What the missing-photo message calls it: «Falta la foto delantera».
     */
    public function missingMessage(): string
    {
        return match ($this) {
            self::Front => 'Falta la foto delantera.',
            self::Rear => 'Falta la foto posterior.',
            self::RightSide => 'Falta la foto del lateral derecho.',
            self::LeftSide => 'Falta la foto del lateral izquierdo.',
            self::InstrumentPanel => 'Falta la foto del panel con el vehículo encendido.',
            self::Dashboard => 'Falta la foto del tablero.',
            self::Trunk => 'Falta la foto de la cajuela.',
            self::Engine => 'Falta la foto del motor.',
            self::Damage => 'Falta la foto del daño.',
        };
    }

    /**
     * The shots taken every time, one of each.
     *
     * @return list<self>
     */
    public static function required(): array
    {
        return [self::Front, self::Rear, self::RightSide, self::LeftSide, self::InstrumentPanel, self::Dashboard, self::Trunk, self::Engine];
    }

    /**
     * The required shots in screen order: [['value' => 'front', 'label' => 'Delantera', 'hint' => '...'], ...].
     *
     * @return list<array{value: string, label: string, hint: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $shot): array => ['value' => $shot->value, 'label' => $shot->label(), 'hint' => $shot->hint()],
            self::required(),
        );
    }
}
