<?php

namespace Database\Factories;

use App\Enums\DocumentExportStatus;
use App\Enums\DocumentType;
use App\Models\DocumentExport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DocumentExport>
 */
class DocumentExportFactory extends Factory
{
    /**
     * A requisition PDF that was just requested.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => DocumentType::Requisition,
            'status' => DocumentExportStatus::Pending,
        ];
    }

    /**
     * Generated and waiting to be downloaded.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => DocumentExportStatus::Completed,
            'path' => 'exports/'.fake()->uuid().'.pdf',
            'file_name' => 'requisicion-001_TEST.pdf',
            'completed_at' => now(),
        ]);
    }
}
