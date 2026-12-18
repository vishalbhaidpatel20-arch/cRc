<?php

namespace App\Models;

use App\Models\Concerns\HasActiveFlag;
use Database\Factories\CrmSourceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Where a CRM lead came from (Website, Referral, Campaign...). Shared reference data, not owned by anyone. */
class CrmSource extends Model
{
    use HasActiveFlag;

    /** @use HasFactory<CrmSourceFactory> */
    use HasFactory;

    protected $primaryKey = 'crm_source_id';

    public $timestamps = false;

    protected $fillable = ['name', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'created_at' => 'datetime'];
    }
}
