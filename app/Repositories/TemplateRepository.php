<?php

namespace App\Repositories;

use App\Models\Template;
use Illuminate\Support\Collection;

class TemplateRepository
{
    public function getActive(): Collection
    {
        return Template::where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'is_premium']);
    }
}
