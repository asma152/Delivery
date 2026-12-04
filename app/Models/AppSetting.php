<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_name',
        'support_phone',
        'support_email',
        'logo_path',
        'label_title',
        'label_footer',
        'integration_trigger_cities',
        'integration_default_send_statuses',
        'integration_default_send_payment_statuses',
        'integration_default_receive_statuses',
        'integration_default_payment_statuses',
        'integration_requires_barcode',
        'integration_operation_rules',
        'role_catalog',
    ];

    protected $casts = [
        'integration_trigger_cities' => 'array',
        'integration_default_send_statuses' => 'array',
        'integration_default_send_payment_statuses' => 'array',
        'integration_default_receive_statuses' => 'array',
        'integration_default_payment_statuses' => 'array',
        'integration_requires_barcode' => 'boolean',
        'integration_operation_rules' => 'array',
        'role_catalog' => 'array',
    ];
}
