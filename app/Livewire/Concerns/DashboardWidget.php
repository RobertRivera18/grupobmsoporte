<?php

namespace App\Livewire\Concerns;

use Closure;
use Illuminate\Support\Facades\Cache;


trait DashboardWidget
{
    protected function dashboardCacheTtl(): int
    {
        return 300;
    }

    protected function placeholderHeight(): int
    {
        return 320;
    }

    public function placeholder(array $params = [])
    {
        return view('livewire.placeholders.dashboard-card', [
            'minHeight' => $this->placeholderHeight(),
        ]);
    }

    protected function rememberDashboard(string $key, Closure $callback): mixed
    {
        return Cache::remember("dashboard:{$key}", $this->dashboardCacheTtl(), $callback);
    }
}
