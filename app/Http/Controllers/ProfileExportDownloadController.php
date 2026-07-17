<?php

namespace App\Http\Controllers;

use App\Enums\ExportStatus;
use App\Models\Company;
use App\Models\Profile;
use App\Models\ProfileExport;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileExportDownloadController extends Controller
{
    public function show(Company $company, ProfileExport $profileExport): StreamedResponse
    {
        abort_unless($profileExport->company_id === $company->id, 404);

        Gate::authorize('viewAny', [Profile::class, $company]);

        abort_unless($profileExport->status === ExportStatus::Completed, 404);

        return Storage::disk('local')->download(
            $profileExport->file_path,
            "perfiles-{$company->slug}-{$profileExport->created_at->format('Y-m-d-His')}.csv"
        );
    }
}
