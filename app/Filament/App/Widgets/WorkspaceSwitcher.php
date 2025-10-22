<?php

namespace App\Filament\App\Widgets;

use Filament\Widgets\Widget;
use Stancl\Tenancy\Database\Models\Tenant;
use Illuminate\Support\Facades\Session;

class WorkspaceSwitcher extends Widget
{
    protected static string $view = 'filament.app.widgets.workspace-switcher';

    protected int | string | array $columnSpan = 'full';

    public $selectedWorkspaceId = '';

    public function mount(): void
    {
        $this->selectedWorkspaceId = Session::get('tenant_id', '');
    }

    public function getCurrentWorkspace(): ?Tenant
    {
        $tenantId = Session::get('tenant_id');

        if (!$tenantId) {
            return null;
        }

        return Tenant::find($tenantId);
    }

    public function getAvailableWorkspaces(): array
    {
        // For now, return all workspaces
        // In the future, this should be filtered by user's workspace membership
        return Tenant::all()->pluck('id', 'id')->toArray();
    }

    public function updatedSelectedWorkspaceId($value): void
    {
        if (!empty($value)) {
            Session::put('tenant_id', $value);
            // Redirect to refresh the page and apply new tenant context
            $this->redirect('/app');
        }
    }
}
