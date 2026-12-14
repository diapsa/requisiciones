<?php

namespace App\Models;

use App\Enums\DocumentExportStatus;
use App\Enums\DocumentType;
use Carbon\CarbonImmutable;
use Database\Factories\DocumentExportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

/**
 * A PDF someone asked for. It is generated on the queue and only that person downloads it.
 *
 * @property DocumentType $type
 * @property DocumentExportStatus $status
 * @property array{from: string, to: string, project_id: int|null}|null $filters
 * @property string|null $file_name
 * @property string|null $path
 * @property string|null $error
 * @property CarbonImmutable|null $completed_at
 */
#[Fillable(['user_id', 'type', 'exportable_type', 'exportable_id', 'filters', 'status', 'file_name', 'path', 'error', 'completed_at'])]
class DocumentExport extends Model
{
    /** @use HasFactory<DocumentExportFactory> */
    use HasFactory, Prunable;

    /** Private disk: the files are served only through the download route. */
    public const string Disk = 'local';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => DocumentType::class,
            'status' => DocumentExportStatus::class,
            'filters' => 'array',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The requisition or expense report it prints; empty for the general report, which uses the filters.
     *
     * @return MorphTo<Model, $this>
     */
    public function exportable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * A PDF reflects the data at the moment it was generated, so it is kept only for the configured hours.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<=', now()->subHours((int) config('documents.ttl_hours')));
    }

    /**
     * Delete the file along with the record.
     */
    protected function pruning(): void
    {
        if ($this->path !== null) {
            Storage::disk(self::Disk)->delete($this->path);
        }
    }
}
