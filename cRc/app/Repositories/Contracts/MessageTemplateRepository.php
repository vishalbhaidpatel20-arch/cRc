<?php

namespace App\Repositories\Contracts;

use App\Models\MessageTemplate;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface MessageTemplateRepository extends Repository
{
    /**
     * Templates for the list page, by category, name, channel. A null channel or category means any;
     * $status is "active", "inactive" or any other value for all.
     */
    public function listing(?string $channel, ?string $category, string $status, int $perPage): LengthAwarePaginator;

    /** The list page (1-based) of the default (active) list where this template sits; 1 when it is not in it. */
    public function pageOf(MessageTemplate $template, int $perPage): int;
}
