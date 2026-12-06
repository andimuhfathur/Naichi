<?php

namespace App\Http\Controllers\Api\AI;

use App\Http\Controllers\Controller;
use App\Models\{AiNotification, AiOperationalFactor, Ingredient, PortionPrediction, PortionPredictionItem, PurchaseAudit};
use App\Services\AI\{AiFeedbackService, DemandPlanningService, NaichiAiClient};
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AiController extends Controller
{
    public function __construct(private NaichiAiClient $ai, private DemandPlanningService $planning, private AiFeedbackService $feedback) {}
    public function health()
    {
        return response()->json($this->ai->health());
    }

    public function baselineIngredients()
    {
        return response()->json([
            'data' => Ingredient::query()->with('baseUnit')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }
    public function notifications(Request $r)
    {
        $q = AiNotification::query()->latest();
        if ($r->boolean('unread')) $q->whereNull('read_at');
        return response()->json(['data' => $q->paginate(25)]);
    }
    public function readNotification(AiNotification $notification)
    {
        $notification->update(['read_at' => now()]);
        return response()->json(['data' => $notification->fresh()]);
    }
    public function factors(Request $r)
    {
        $from = $r->query('from', now()->toDateString());
        $to = $r->query('to', now()->addDays(30)->toDateString());
        return response()->json(['data' => AiOperationalFactor::whereBetween('operational_date', [$from, $to])->orderBy('operational_date')->get()]);
    }
    public function saveFactors(Request $r)
    {
        $data = $r->validate(['operational_date' => 'required|date', 'is_holiday' => 'sometimes|boolean', 'is_ramadhan' => 'sometimes|boolean', 'is_paceklik' => 'sometimes|boolean', 'hujan_intensity' => 'sometimes|integer|between:0,2', 'promo_aktif' => 'sometimes|boolean', 'capacity_max' => 'sometimes|integer|between:50,2000']);
        $row = AiOperationalFactor::updateOrCreate(['operational_date' => $data['operational_date']], $data + ['updated_by' => $r->user()->id]);
        return response()->json(['data' => $row]);
    }
    public function forecast(Request $r)
    {
        $data = $r->validate(['target_date' => 'required|date|after_or_equal:today']);
        $prediction = $this->planning->generate($data['target_date'], $r->user()->id);
        return response()->json(['message' => 'Prediksi berhasil dibuat.', 'data' => $prediction], 201);
    }
    public function predictions(Request $r)
    {
        $q = PortionPrediction::with('items.menu', 'ingredients.ingredient.baseUnit')->latest('target_date');
        if ($r->filled('target_date')) $q->whereDate('target_date', $r->query('target_date'));
        return response()->json(['data' => $q->paginate(20)]);
    }
    public function showPrediction(PortionPrediction $prediction)
    {
        return response()->json(['data' => $prediction->load('items.menu', 'items.recipe', 'ingredients.ingredient.baseUnit', 'generatedBy')]);
    }
    public function updateProduction(Request $r, PortionPredictionItem $item)
    {
        $data = $r->validate(['recommended_portions' => 'required|integer|min:0', 'approve' => 'sometimes|boolean']);
        $item = $this->planning->updateProduction($item, $data['recommended_portions'], $r->user()->id, (bool)($data['approve'] ?? false));
        return response()->json(['data' => $item]);
    }
    public function approveProduction(Request $r, PortionPredictionItem $item)
    {
        $item = $this->planning->updateProduction($item, (int) ($item->recommended_portions ?? $item->predicted_portions), $r->user()->id, true);
        return response()->json(['data' => $item]);
    }
    public function actual(Request $r, PortionPredictionItem $item)
    {
        $data = $r->validate(['actual_portions' => 'required|integer|min:0', 'notes' => 'nullable|string|max:2000']);
        return response()->json(['data' => $this->planning->recordActual($item, $data['actual_portions'], $r->user()->id, $data['notes'] ?? null)]);
    }
    public function auditFeedback(Request $r, PurchaseAudit $audit)
    {
        $data = $r->validate(['label' => 'required|in:WAJAR,JANGGAL', 'comment' => 'nullable|string|max:2000']);
        return response()->json(['message' => 'Feedback audit tersimpan.', 'data' => $this->feedback->audit($audit, $r->user()->id, $data['label'], $data['comment'] ?? null)], 201);
    }
    public function predictionFeedback(Request $r, PortionPredictionItem $item)
    {
        $data = $r->validate(['feedback_type' => 'required|in:confirmed,corrected,false_positive,false_negative,other', 'comment' => 'nullable|string|max:2000']);
        if ($item->actual_portions === null) throw ValidationException::withMessages(['actual_portions' => ['Catat jumlah aktual sebelum memberikan feedback prediksi.']]);
        return response()->json(['data' => $this->feedback->prediction($item, $r->user()->id, $data['feedback_type'], $data['comment'] ?? null)], 201);
    }

    /** Register a validated Laravel ingredient in the AI price baseline. */
    public function registerIngredientBaseline(Request $r, Ingredient $ingredient)
    {
        if (!$ingredient->is_active) throw ValidationException::withMessages(['ingredient' => ['Bahan tidak aktif tidak dapat didaftarkan ke baseline AI.']]);
        $data = $r->validate([
            'jalur_default' => 'required|in:pasar_basah_subuh,toko_grosir_kering,pemasok_rutin,online',
            'harga_awal_rp' => 'required|numeric|gt:0',
            'wajib_timbang_ulang' => 'sometimes|boolean',
        ]);
        $ingredient->loadMissing('baseUnit');
        $unit = $this->universalUnit($ingredient);
        try {
            $result = $this->ai->baselineRegister([
                'kode_bahan' => $ingredient->ingredient_code,
                'nama_tampil' => $ingredient->name,
                'jalur_default' => $data['jalur_default'],
                'satuan' => $unit,
                'harga_awal_rp' => (float) $data['harga_awal_rp'],
                'wajib_timbang_ulang' => (bool) ($data['wajib_timbang_ulang'] ?? false),
            ]);
        } catch (RuntimeException $e) {
            if (str_contains($e->getMessage(), 'HTTP 409')) return response()->json(['message' => 'Bahan sudah terdaftar pada baseline AI. Gunakan endpoint update harga.'], 409);
            throw $e;
        }
        return response()->json(['message' => 'Bahan master berhasil didaftarkan ke baseline AI.', 'data' => $result], 201);
    }

    /** Update the AI baseline only after an Admin has approved a price. */
    public function updateIngredientBaseline(Request $r, Ingredient $ingredient)
    {
        if (!$ingredient->is_active) throw ValidationException::withMessages(['ingredient' => ['Bahan tidak aktif tidak dapat memperbarui baseline AI.']]);
        $data = $r->validate(['harga_disetujui_rp' => 'required|numeric|gt:0']);
        $ingredient->loadMissing('baseUnit');
        try {
            $result = $this->ai->baselineUpdate([
                'kode_bahan' => $ingredient->ingredient_code,
                'satuan' => $this->universalUnit($ingredient),
                'harga_disetujui_rp' => (float) $data['harga_disetujui_rp'],
            ]);
        } catch (RuntimeException $e) {
            if (str_contains($e->getMessage(), 'HTTP 404')) return response()->json(['message' => 'Bahan belum terdaftar pada baseline AI. Daftarkan terlebih dahulu.'], 404);
            throw $e;
        }
        return response()->json(['message' => 'Baseline harga AI berhasil diperbarui.', 'data' => $result]);
    }

    private function universalUnit(Ingredient $ingredient): string
    {
        return match ($ingredient->baseUnit?->dimension) {
            'mass', 'weight' => 'kg',
            'volume' => 'liter',
            'count' => 'pcs',
            default => throw ValidationException::withMessages(['base_unit' => ['Dimensi satuan bahan belum didukung AI.']]),
        };
    }


    /** Stocker may see only audits connected to purchases they created or received. */
    public function stockerAudits(Request $r)
    {
        $userId = (int) $r->user()->id;
        $query = PurchaseAudit::query()
            ->with('purchase', 'purchaseItem.ingredient')
            ->whereHas('purchase', fn ($q) => $q->where('purchased_by', $userId)->orWhere('received_by', $userId))
            ->latest();

        if ($r->filled('stage')) $query->where('audit_stage', $r->query('stage'));
        if ($r->filled('warning')) $query->where('status_peringatan', $r->query('warning'));

        return response()->json(['data' => $query->paginate(25)]);
    }

    /** Notifications are scoped to the stocker's own purchase and audit records. */
    public function stockerNotifications(Request $r)
    {
        $query = $this->stockerNotificationQuery((int) $r->user()->id)->latest();
        if ($r->boolean('unread')) $query->whereNull('read_at');

        return response()->json(['data' => $query->paginate(25)]);
    }

    public function readStockerNotification(Request $r, AiNotification $notification)
    {
        $owned = $this->stockerNotificationQuery((int) $r->user()->id)
            ->whereKey($notification->id)
            ->firstOrFail();
        $owned->update(['read_at' => now()]);

        return response()->json(['data' => $owned->fresh()]);
    }

    private function stockerNotificationQuery(int $userId)
    {
        $purchaseIds = \App\Models\Purchase::query()
            ->where(fn ($q) => $q->where('purchased_by', $userId)->orWhere('received_by', $userId))
            ->pluck('id');
        $auditIds = PurchaseAudit::query()->whereIn('purchase_id', $purchaseIds)->pluck('id');

        return AiNotification::query()->where(function ($query) use ($purchaseIds, $auditIds) {
            $query->where(function ($q) use ($purchaseIds) {
                $q->where('related_type', 'purchase')->whereIn('related_id', $purchaseIds);
            })->orWhere(function ($q) use ($auditIds) {
                $q->where('related_type', 'purchase_audit')->whereIn('related_id', $auditIds);
            });
        });
    }

    public function audits(Request $r)
    {
        $q = PurchaseAudit::with('purchase', 'purchaseItem.ingredient')->latest();
        if ($r->filled('stage')) $q->where('audit_stage', $r->query('stage'));
        if ($r->filled('warning')) $q->where('status_peringatan', $r->query('warning'));
        return response()->json(['data' => $q->paginate(25)]);
    }
}
