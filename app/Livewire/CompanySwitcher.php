<?php

namespace App\Livewire;

use App\Models\Company;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class CompanySwitcher extends Component
{
    public function switchTo(Company $company)
    {
        abort_unless(auth()->user()->belongsToCompany($company), 403);

        session(['current_company_id' => $company->id]);

        return $this->redirect(route('companies.profiles.index', $company), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.company-switcher', [
            'companies' => auth()->user()->companies,
            'current' => auth()->user()->currentCompany(),
        ]);
    }
}
