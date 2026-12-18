<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One move of a deal through the pipeline (from_stage NULL = created). Append-only. Read through a visible deal. */
class CrmDealStageChange extends Model
{
    protected $table = 'crm_deal_stage_history';

    protected $primaryKey = 'crm_deal_stage_id';

    public $timestamps = false;

    protected $fillable = ['crm_deal_id', 'from_stage', 'to_stage', 'user_id', 'changed_at'];

    protected function casts(): array
    {
        return ['changed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id')->withTrashed();
    }
}
