<?php

namespace App\Policies;

use App\Models\DocumentExport;
use App\Models\User;

class DocumentExportPolicy
{
    /**
     * Only whoever asked for the PDF follows it and downloads it.
     */
    public function view(User $user, DocumentExport $documentExport): bool
    {
        return $documentExport->user_id === $user->id;
    }
}
