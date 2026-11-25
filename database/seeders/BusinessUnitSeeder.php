<?php

namespace Database\Seeders;

use App\Models\BusinessUnit;
use Illuminate\Database\Seeder;

class BusinessUnitSeeder extends Seeder
{
    /**
     * Business units by the code that goes in the folio (docs/analisis-formatos-excel.md): 089_SALT_CLIENTE.
     *
     * @var array<string, string>
     */
    private const BUSINESS_UNITS = [
        'SALT' => 'Saltillo',
    ];

    /**
     * Create the missing business units. Safe to run more than once, and it keeps the administrator's edits.
     */
    public function run(): void
    {
        foreach (self::BUSINESS_UNITS as $code => $name) {
            BusinessUnit::query()->firstOrCreate(['code' => $code], ['name' => $name]);
        }
    }
}
