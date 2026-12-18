<?php

namespace App\Http\Controllers\Api\Crm;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\CrmLeadRepository;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/** GET /api/crm/reports/owners: leads per owner by status, plus activities. Admins see everyone, agents only themselves. */
class ReportController extends Controller
{
    use ApiResponse;

    public function owners(CrmLeadRepository $leads): JsonResponse
    {
        return $this->success($leads->ownerReport()->values(), 'Owner report.');
    }
}
