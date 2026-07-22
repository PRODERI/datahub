<?php

use App\Http\Controllers\EmailUnsubscribeController;
use App\Http\Controllers\ProfileExportDownloadController;
use App\Livewire\Admin\CompanyCrud;
use App\Livewire\Admin\RoleCrud;
use App\Livewire\Admin\UserCrud;
use App\Livewire\Catalogs\ApiClientCrud;
use App\Livewire\Catalogs\BusinessLineCrud;
use App\Livewire\Catalogs\FormCrud;
use App\Livewire\Catalogs\LeadSourceCrud;
use App\Livewire\Catalogs\ProductCrud;
use App\Livewire\Catalogs\ProfileImportCrud;
use App\Livewire\Catalogs\ProfileStatusCrud;
use App\Livewire\CompanySettings;
use App\Livewire\Dashboard;
use App\Livewire\Emails\EmailCampaignCrud;
use App\Livewire\Emails\EmailCampaignLogIndex;
use App\Livewire\Emails\EmailTemplateCrud;
use App\Livewire\MergeCandidates\MergeCandidateIndex;
use App\Livewire\Profiles\ProfileExportCrud;
use App\Livewire\Profiles\ProfileIndex;
use App\Livewire\Profiles\ProfileShow;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::get('email/unsubscribe/{profile}', [EmailUnsubscribeController::class, 'show'])
    ->middleware('signed')
    ->name('email.unsubscribe');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', Dashboard::class)->name('dashboard');
});

Route::middleware(['auth', 'superadmin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::livewire('companies', CompanyCrud::class)->name('companies.index');
    });

Route::middleware(['auth', 'company.access'])
    ->prefix('companies/{company}')
    ->name('companies.')
    ->group(function () {
        Route::livewire('profiles', ProfileIndex::class)->name('profiles.index');
        Route::livewire('profiles/{profile}', ProfileShow::class)->name('profiles.show');
        Route::livewire('merge-candidates', MergeCandidateIndex::class)->name('merge-candidates.index');
        Route::livewire('profile-exports', ProfileExportCrud::class)->name('profile-exports.index');
        Route::get('profile-exports/{profileExport}/download', [ProfileExportDownloadController::class, 'show'])->name('profile-exports.download');
        Route::livewire('catalogs/lead-sources', LeadSourceCrud::class)->name('catalogs.lead-sources');
        Route::livewire('catalogs/business-lines', BusinessLineCrud::class)->name('catalogs.business-lines');
        Route::livewire('catalogs/products', ProductCrud::class)->name('catalogs.products');
        Route::livewire('catalogs/profile-statuses', ProfileStatusCrud::class)->name('catalogs.profile-statuses');
        Route::livewire('catalogs/forms', FormCrud::class)->name('catalogs.forms');
        Route::livewire('catalogs/imports', ProfileImportCrud::class)->name('catalogs.imports');
        Route::livewire('forms/{form}/api-clients', ApiClientCrud::class)->name('forms.api-clients');
        Route::livewire('email/templates', EmailTemplateCrud::class)->name('email.templates');
        Route::livewire('email/campaigns', EmailCampaignCrud::class)->name('email.campaigns');
        Route::livewire('email/logs', EmailCampaignLogIndex::class)->name('email.logs');
        Route::livewire('settings', CompanySettings::class)->name('settings');
        Route::livewire('users', UserCrud::class)->name('users.index');
        Route::livewire('roles', RoleCrud::class)->name('roles.index');
    });

require __DIR__.'/settings.php';
