<?php

namespace App\Repositories;

use App\Models\MessageTemplate;
use App\Repositories\Contracts\MessageTemplateRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentMessageTemplateRepository extends EloquentRepository implements MessageTemplateRepository
{
    protected function model(): string
    {
        return MessageTemplate::class;
    }

    private function ordered()
    {
        return $this->query()->orderBy('category')->orderBy('name')->orderBy('channel')->orderBy('template_id');
    }

    public function listing(?string $channel, ?string $category, string $status, int $perPage): LengthAwarePaginator
    {
        return $this->ordered()
            ->when($channel !== null, fn ($q) => $q->where('channel', $channel))
            ->when($category !== null, fn ($q) => $q->where('category', $category))
            ->when($status === 'active', fn ($q) => $q->active())   // scopes from the HasActiveFlag trait
            ->when($status === 'inactive', fn ($q) => $q->inactive())
            ->paginate($perPage);
    }

    public function pageOf(MessageTemplate $template, int $perPage): int
    {
        $position = $this->ordered()->active()->pluck('template_id')->search($template->template_id);

        return $position === false ? 1 : intdiv($position, $perPage) + 1;
    }
}
