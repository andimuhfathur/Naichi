<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int|null $role_id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Relasi User ke Role.
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Konfigurasi tipe data atribut.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function confirmedPayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'confirmed_by');
    }

    public function kitchenStatusLogs(): HasMany
    {
        return $this->hasMany(KitchenStatusLog::class, 'changed_by');
    }

    public function locationLogs()
    {
        return $this->hasMany(EmployeeLocationLog::class);
    }

    public function purchases()
    {
        return $this->hasMany(Purchase::class, 'purchased_by');
    }

    public function receivedPurchases()
    {
        return $this->hasMany(Purchase::class, 'received_by');
    }

    public function purchaseAuditsReviewed()
    {
        return $this->hasMany(PurchaseAudit::class, 'reviewed_by');
    }

    public function portionPredictionsGenerated()
    {
        return $this->hasMany(PortionPrediction::class, 'generated_by');
    }

    public function aiFeedbackSubmitted()
    {
        return $this->hasMany(AiFeedback::class, 'submitted_by');
    }
}