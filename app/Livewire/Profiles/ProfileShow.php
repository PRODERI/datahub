<?php

namespace App\Livewire\Profiles;

use App\Models\Company;
use App\Models\Profile;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Perfil')]
class ProfileShow extends Component
{
    public Company $company;

    public Profile $profile;

    public string $activeTab = 'comentarios';

    public function mount(Company $company, Profile $profile): void
    {
        abort_unless($profile->company_id === $company->id, 404);

        $this->authorize('view', $profile);

        $this->company = $company;
        $this->profile = $profile;
    }

    public function setActiveTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function render(): View
    {
        return view('livewire.profiles.profile-show');
    }
}
