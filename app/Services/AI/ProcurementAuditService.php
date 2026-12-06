<?php

namespace App\Services\AI;

use App\Models\{Purchase, PurchaseItem, PurchaseAudit};
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Throwable;

class ProcurementAuditService
{
    public function __construct(private NaichiAiClient $ai, private AiAlertService $alerts) {}
    public function auditPurchase(Purchase $purchase): void
    {
        foreach ($purchase->items()->with('ingredient.baseUnit')->get() as $item) $this->run($purchase, $item, 'procurement', null);
    }
    public function auditReceiving(Purchase $purchase): void
    {
        $purchase->load('items.ingredient.baseUnit');
        if ($purchase->status !== 'received') return; // Jangan menilai partial receipt sebagai kekurangan final.
        foreach ($purchase->items as $item) $this->run($purchase, $item, 'receiving', (float)$item->received_base_quantity);
    }
    private function run(Purchase $purchase, PurchaseItem $item, string $stage, ?float $received): void
    {
        $audit = DB::transaction(function () use ($purchase, $item, $stage) {
            PurchaseItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
            $version = (int) PurchaseAudit::query()
                ->where('purchase_item_id', $item->id)
                ->where('audit_stage', $stage)
                ->max('audit_version') + 1;

            return PurchaseAudit::create([
                'purchase_id' => $purchase->id,
                'purchase_item_id' => $item->id,
                'audit_stage' => $stage,
                'audit_version' => $version,
                'model_name' => 'naichi-ai-procurement',
                'status' => 'pending',
                'review_status' => 'pending',
            ]);
        }, 3);

        try {
            $baseUnit = $item->ingredient?->baseUnit;
            if (!$baseUnit) {
                throw new \RuntimeException('Satuan dasar bahan tidak ditemukan; audit AI tidak dapat menormalisasi transaksi.');
            }

            $unit = $this->unit($baseUnit->dimension ?? '', $baseUnit->symbol ?? '');
            $factor = (float) $baseUnit->conversion_factor;
            if ($factor <= 0) {
                throw new \RuntimeException('Faktor konversi satuan dasar harus lebih besar dari nol.');
            }

            $baseQuantityPerPurchaseUnit = (float) $item->base_quantity_per_unit;
            if ($baseQuantityPerPurchaseUnit <= 0) {
                throw new \RuntimeException('Konversi satuan pembelian tidak valid.');
            }

            $universalQuantityPerPurchaseUnit = $baseQuantityPerPurchaseUnit * $factor;
            $claimed = (float) $item->quantity * $universalQuantityPerPurchaseUnit;
            $price = (float) $item->unit_price / $universalQuantityPerPurchaseUnit;
            $payload = [
                'kode_bahan' => $item->ingredient->ingredient_code,
                'satuan' => $unit,
                'jalur_belanja' => $purchase->purchase_channel,
                'harga_satuan_klaim' => round($price, 2),
                'qty_klaim' => round($claimed, 3),
                'jam_belanja_wita' => (float) $purchase->purchased_hour_wita,
                'qty_diterima_kg' => $unit === 'kg' && $stage === 'receiving'
                    ? round((float) $received * $factor, 3)
                    : null,
                'kode_pedagang' => $purchase->merchant_code,
                'pedagang_status' => $purchase->merchant_status,
            ];

            $audit->update(['input_snapshot' => $payload]);
            $out = $this->ai->auditProcurement($payload);
            $warning = $out['status_peringatan'] ?? 'INFO_LOG';
            $notify = (bool) ($out['kirim_notif_admin'] ?? false);

            $audit->update([
                'model_version' => $out['version'] ?? null,
                'status' => 'completed',
                'status_peringatan' => $warning,
                'kirim_notif_admin' => $notify,
                'risk_level' => match ($warning) {
                    'KRITIS' => 'critical',
                    'WASPADA' => 'high',
                    'INFO_LOG' => 'low',
                    default => 'low',
                },
                'recommendation' => $this->recommendation($out['aksi_disarankan'] ?? ''),
                'anomaly_score' => $out['ml_anomaly_probability'] ?? null,
                'baseline_unit_price' => $out['harga_patokan_median_rp'] ?? null,
                'observed_unit_price' => round($price, 2),
                'price_difference_amount' => $out['total_selisih_rp'] ?? null,
                'price_deviation_percentage' => $out['kenaikan_harga_pct'] ?? null,
                'quantity_deviation_percentage' => $out['selisih_timbangan_pct'] ?? null,
                'model_output' => $out,
                'findings' => $out['flags'] ?? [],
                'audited_at' => now(),
            ]);

            if ($notify) {
                $this->alerts->create(
                    'procurement_audit',
                    $warning === 'KRITIS' ? 'critical' : 'warning',
                    "Audit pengadaan {$warning}",
                    $out['alasan_ringkas'] ?? 'Audit memerlukan pemeriksaan Admin.',
                    'purchase_audit',
                    $audit->id,
                    ['purchase_code' => $purchase->purchase_code, 'ingredient' => $item->ingredient->name, 'audit_stage' => $stage, 'output' => $out]
                );
            }
        } catch (Throwable $e) {
            $audit->update([
                'status' => 'failed',
                'error_message' => Str::limit($e->getMessage(), 2000),
                'audited_at' => now(),
            ]);

            try {
                $this->alerts->create(
                    'ai_service_error',
                    'warning',
                    'Audit AI gagal diproses',
                    'Audit pengadaan gagal diproses: ' . Str::limit($e->getMessage(), 500),
                    'purchase_audit',
                    $audit->id,
                    ['purchase_code' => $purchase->purchase_code, 'ingredient' => $item->ingredient?->name, 'audit_stage' => $stage]
                );
            } catch (Throwable $alertError) {
                report($alertError);
            }
        }
    }
    private function unit(string $dimension, string $symbol): string
    {
        return match ($dimension) {
            'mass' => 'kg',
            'weight' => 'kg',
            'volume' => 'liter',
            'count' => 'pcs',
            default => throw new \RuntimeException("Dimensi satuan '{$dimension}' ({$symbol}) belum didukung kontrak AI.")
        };
    }
    private function recommendation(string $action): string
    {
        return match ($action) {
            'STOP_BUY' => 'stop_buy',
            'TAHAN_APPROVAL_CEK_OWNER', 'CEK_ADMIN_SANTAI', 'EVALUASI_BLACKLIST_PEDAGANG', 'PERINGATAN_PEDAGANG_BLACKLIST' => 'review',
            default => 'approve'
        };
    }
}
