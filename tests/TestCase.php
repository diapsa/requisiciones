<?php

namespace Tests;

use App\Enums\VehicleShot;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }

    /**
     * A photo for each shot the vehicle inspection asks for when it leaves or comes back, keyed as the form sends them.
     *
     * @return array<string, UploadedFile>
     */
    protected function vehicleShots(): array
    {
        $shots = [];

        foreach (VehicleShot::required() as $shot) {
            $shots[$shot->value] = UploadedFile::fake()->image("{$shot->value}.jpg");
        }

        return $shots;
    }
}
