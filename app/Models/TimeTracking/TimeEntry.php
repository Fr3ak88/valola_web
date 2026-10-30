<?php

namespace App\Models\TimeTracking;

use App\Models\Crm\Customer;
use App\Models\FieldService\FieldServiceJob;
use App\Models\Maintenance\MaintenanceRequest;
use App\Models\Projectplannung\Project;
use App\Models\Support\SupportTicket;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimeEntry extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'offline_sync_id',
        'support_ticket_id',
        'project_id',
        'maintenance_request_id',
        'field_service_job_id',
        'customer_id',
        'user_id',
        'author_name',
        'entry_date',
        'minutes',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'minutes' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $entry) {
            if ($entry->maintenance_request_id && MaintenanceRequest::on('tenant')->find($entry->maintenance_request_id)?->isBillingLocked()) {
                throw new \LogicException('Time entries for reserved jobs cannot be changed.');
            }
            if ($entry->field_service_job_id && FieldServiceJob::on('tenant')->find($entry->field_service_job_id)?->isBillingLocked()) {
                throw new \LogicException('Time entries for reserved jobs cannot be changed.');
            }
        });

        static::deleting(function (self $entry) {
            if ($entry->maintenance_request_id && MaintenanceRequest::on('tenant')->find($entry->maintenance_request_id)?->isBillingLocked()) {
                throw new \LogicException('Time entries for reserved jobs cannot be deleted.');
            }
            if ($entry->field_service_job_id && FieldServiceJob::on('tenant')->find($entry->field_service_job_id)?->isBillingLocked()) {
                throw new \LogicException('Time entries for reserved jobs cannot be deleted.');
            }
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function supportTicket(): BelongsTo
    {
        return $this->belongsTo(SupportTicket::class);
    }

    public function maintenanceRequest(): BelongsTo
    {
        return $this->belongsTo(MaintenanceRequest::class);
    }

    public function fieldServiceJob(): BelongsTo
    {
        return $this->belongsTo(FieldServiceJob::class);
    }
}
