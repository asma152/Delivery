<?php

namespace App\Models;

use App\Support\Admin\AdminAccessMatrix;
use App\Support\Roles\RoleCatalog;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'name',
    'email',
    'password',
    'profile_photo_path',
    'role',
    'status',
    'phone',
    'secondary_phone',
    'address',
    'city',
    'cin',
    'cin_document_path',
    'vat_number',
    'gender',
    'date_of_birth',
    'nationality',
    'social_security_number',
    'family_status',
    'children_count',
    'is_head_of_family',
    'emergency_contact_name',
    'emergency_contact_phone',
    'emergency_contact_relationship',
    'bank_name',
    'rib_number',
    'bank_account_number',
    'net_salary',
    'returned_rate',
    'tax_rate',
    'shipper_extra_fee',
    'shipper_payment_type',
    'shipper_payment_frequency',
    'governorate_delivery_rates',
    'governorate_return_rates',
    'driver_type',
    'manager_name',
    'contract_type',
    'is_flat_rate',
    'is_young_entrepreneur',
    'vehicle_name',
    'vehicle_registration',
    'vehicle_type',
    'vehicle_brand',
    'vehicle_model',
    'vehicle_capacity',
    'vehicle_year',
    'vehicle_color',
    'vehicle_photo_path',
    'cin_document_path',
    'cin_back_document_path',
    'patente_document_path',
    'shipper_identity_document_path',
    'shipper_vat_document_path',
    'shipper_rib_document_path',
    'delivered_rate',
    'average_rating',
    'notes',
    'access_scopes',
    'created_by',
    'activated_at',
    'deactivated_at',
    'suspended_at',
    'last_shipper_activity_at',
    'api_key',
    'api_enabled',
    'api_key_generated_at',
])]
#[Hidden(['password', 'remember_token', 'password_plain_enc'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'date_of_birth' => 'date',
            'activated_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'suspended_at' => 'datetime',
            'last_shipper_activity_at' => 'datetime',
            'api_key_generated_at' => 'datetime',
            'api_enabled' => 'boolean',
            'is_head_of_family' => 'boolean',
            'is_flat_rate' => 'boolean',
            'is_young_entrepreneur' => 'boolean',
            'children_count' => 'integer',
            'vehicle_capacity' => 'decimal:2',
            'vehicle_year' => 'integer',
            'delivered_rate' => 'decimal:2',
            'returned_rate' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'shipper_extra_fee' => 'decimal:2',
            'governorate_delivery_rates' => 'array',
            'governorate_return_rates' => 'array',
            'net_salary' => 'decimal:2',
            'average_rating' => 'decimal:1',
            'access_scopes' => 'array',
            // Champs sensibles chiffrés AES-256 au repos (APP_KEY)
            'social_security_number' => 'encrypted',
            'bank_account_number'    => 'encrypted',
        ];
    }

    public function assignedRunsheets(): HasMany
    {
        return $this->hasMany(Runsheet::class, 'driver_id');
    }

    public function openedRunsheets(): HasMany
    {
        return $this->hasMany(Runsheet::class, 'opened_by');
    }

    public function closedRunsheets(): HasMany
    {
        return $this->hasMany(Runsheet::class, 'closed_by');
    }

    public function openedReturnOperations(): HasMany
    {
        return $this->hasMany(ReturnOperation::class, 'opened_by');
    }

    public function closedReturnOperations(): HasMany
    {
        return $this->hasMany(ReturnOperation::class, 'closed_by');
    }

    public function receivedReturnOperations(): HasMany
    {
        return $this->hasMany(ReturnOperation::class, 'received_by');
    }

    public function shipperOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'shipper_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'shipper_id');
    }

    public function apiLogs(): HasMany
    {
        return $this->hasMany(\App\Models\ApiLog::class, 'user_id');
    }

    public function orderHistoryEntries(): HasMany
    {
        return $this->hasMany(OrderHistory::class, 'actor_id');
    }

    public function depots(): BelongsToMany
    {
        return $this->belongsToMany(Depot::class)->withTimestamps();
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'created_by');
    }

    public function createdDrivers(): HasMany
    {
        return $this->hasMany(self::class, 'created_by');
    }

    public function driverDocuments(): HasMany
    {
        return $this->hasMany(DriverDocument::class, 'driver_id');
    }

    public function driverActivities(): HasMany
    {
        return $this->hasMany(DriverActivityLog::class, 'driver_id')
            ->latest('created_at')
            ->latest('id');
    }

    public function hrContracts(): HasMany
    {
        return $this->hasMany(HrEmployeeContract::class, 'user_id')
            ->latest('start_date')
            ->latest('id');
    }

    public function hrLeaveRequests(): HasMany
    {
        return $this->hasMany(HrLeaveRequest::class, 'user_id')
            ->latest('start_date')
            ->latest('id');
    }

    public function hrLeaveBalance(): HasOne
    {
        return $this->hasOne(HrLeaveBalance::class, 'user_id')
            ->latestOfMany('year');
    }

    public function hrPayrollProfile(): HasOne
    {
        return $this->hasOne(HrPayrollProfile::class, 'user_id');
    }

    public function hrPayrollAdjustments(): HasMany
    {
        return $this->hasMany(HrPayrollAdjustment::class, 'user_id')
            ->latest('effective_date')
            ->latest('id');
    }

    public function hrPayrollSlips(): HasMany
    {
        return $this->hasMany(HrPayrollSlip::class, 'user_id')
            ->latest('period_month')
            ->latest('id');
    }

    public function hrAttendanceRecords(): HasMany
    {
        return $this->hasMany(HrAttendanceRecord::class, 'user_id')
            ->latest('attendance_date')
            ->latest('id');
    }

    public function resolvedProfilePhotoPath(): ?string
    {
        $rawPath = trim((string) $this->profile_photo_path);

        if ($rawPath === '') {
            return null;
        }

        $parsedPath = trim((string) parse_url($rawPath, PHP_URL_PATH));
        $disk = Storage::disk('public');

        $candidates = collect([
            $rawPath,
            ltrim($rawPath, '/'),
            preg_replace('#^storage/#', '', ltrim($rawPath, '/')),
            preg_replace('#^public/#', '', ltrim($rawPath, '/')),
            $parsedPath,
            ltrim($parsedPath, '/'),
            preg_replace('#^storage/#', '', ltrim($parsedPath, '/')),
            preg_replace('#^public/#', '', ltrim($parsedPath, '/')),
        ])
            ->filter(fn ($path) => is_string($path) && trim($path) !== '')
            ->map(fn ($path) => trim($path))
            ->unique()
            ->values();

        foreach ($candidates as $candidate) {
            if ($disk->exists($candidate)) {
                return $disk->path($candidate);
            }

            $publicPath = public_path($candidate);

            if (is_file($publicPath)) {
                return $publicPath;
            }
        }

        return null;
    }

    public function profilePhotoUrl(): ?string
    {
        return $this->resolvedProfilePhotoPath() ? route('profile.photo', $this) : null;
    }

    public function isShipper(): bool
    {
        return RoleCatalog::isPortalRole((string) $this->role, 'shipper');
    }

    public function isInternalStaff(): bool
    {
        return in_array(RoleCatalog::portal((string) $this->role), ['admin', 'hr'], true);
    }

    public function resolvedAccessScopes(): array
    {
        $role = (string) $this->role;

        // Admin / super-admin → tous les scopes sans restriction
        if (in_array($role, ['admin', 'super_admin'], true)) {
            return AdminAccessMatrix::allScopes();
        }

        // Source unique de vérité : RoleCatalog (inclut default_scopes et mandatory_scopes)
        $mandatory = collect(RoleCatalog::mandatoryScopesForRole($role));
        $defaults  = collect(RoleCatalog::defaultScopesForRole($role));

        // Aliases pour comptes créés avant la normalisation (ex: 'caisse' → 'cash')
        $scopeAliases = [
            'caisse'    => 'cash',
            'network'   => 'izo_network',
        ];

        $normalize = fn (string $s): string => $scopeAliases[trim($s)] ?? trim($s);

        // Si access_scopes contient des valeurs explicites → utiliser les valeurs stockées
        // (normalisées) + scopes obligatoires du rôle
        $stored = $this->access_scopes;
        if (is_array($stored) && count($stored) > 0) {
            return collect($stored)
                ->map(fn ($s) => $normalize((string) $s))
                ->merge($mandatory->map($normalize))
                ->filter()
                ->unique()
                ->values()
                ->all();
        }

        // Sinon (null ou tableau vide) → scopes par défaut du rôle + obligatoires
        return $defaults
            ->map($normalize)
            ->merge($mandatory->map($normalize))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function canAccessAdminScope(string $scope): bool
    {
        return in_array($scope, $this->resolvedAccessScopes(), true);
    }
}
    
