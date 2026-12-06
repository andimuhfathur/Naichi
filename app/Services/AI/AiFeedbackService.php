<?php

namespace App\Services\AI;

use App\Models\{AiFeedback, PortionPredictionItem, PurchaseAudit};
use Throwable;
use Illuminate\Validation\ValidationException;

class AiFeedbackService
{
    public function __construct(private NaichiAiClient $ai) {}
    public function audit(PurchaseAudit $audit, int $userId, string $label, ?string $comment): AiFeedback
    {
        if (!$audit->model_output || !$audit->input_snapshot) throw ValidationException::withMessages(['audit' => ['Audit belum memiliki input dan output AI.']]);
        $in = $audit->input_snapshot;
        $feedback = AiFeedback::create(['purchase_audit_id' => $audit->id, 'submitted_by' => $userId, 'model_name' => 'naichi-procurement-audit', 'model_version' => $audit->model_version, 'feedback_type' => strtolower($label), 'expected_data' => $audit->model_output, 'actual_data' => ['sync_status' => 'pending'], 'comment' => $comment]);
        try {
            $payload = $in + ['label_admin' => strtoupper($label), 'catatan_admin' => $comment];
            $result = $this->ai->auditFeedback($payload);
            $feedback->update(['actual_data' => ['sync_status' => 'synced', 'ai_feedback_response' => $result]]);
        } catch (Throwable $e) {
            $feedback->update(['actual_data' => ['sync_status' => 'failed', 'sync_error' => substr($e->getMessage(), 0, 1000)]]);
        }
        $audit->update(['reviewed_by' => $userId, 'review_status' => $label === 'WAJAR' ? 'accepted' : 'rejected', 'review_notes' => $comment]);
        return $feedback->fresh();
    }
    public function prediction(PortionPredictionItem $item, int $userId, string $type, ?string $comment): AiFeedback
    {
        return AiFeedback::create(['portion_prediction_item_id' => $item->id, 'submitted_by' => $userId, 'model_name' => 'naichi-demand-forecast', 'model_version' => $item->prediction?->model_version, 'feedback_type' => $type, 'expected_data' => ['predicted_portions' => $item->predicted_portions, 'recommended_portions' => $item->recommended_portions, 'recipe_snapshot' => $item->recipe_snapshot, 'ingredient_requirements' => $item->ingredient_requirements], 'actual_data' => ['actual_portions' => $item->actual_portions], 'comment' => $comment]);
    }
}
