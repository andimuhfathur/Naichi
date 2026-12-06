<?php

namespace App\Services\AI;

use App\Models\AiNotification;
use Illuminate\Support\Facades\Auth;

class AiAlertService
{
    public function create(
        string $type,
        string $severity,
        string $title,
        string $message,
        ?string $relatedType = null,
        ?int $relatedId = null,
        array $data = []
    ): AiNotification {
        return AiNotification::create([
            'type' => $type,
            'severity' => $severity,
            'title' => $title,
            'message' => $message,
            'related_type' => $relatedType,
            'related_id' => $relatedId,
            'data' => $data,
            'created_by' => Auth::id(),
        ]);
    }
}
