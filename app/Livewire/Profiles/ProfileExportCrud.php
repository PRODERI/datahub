<?php

namespace App\Livewire\Profiles;

use App\Enums\ExportStatus;
use App\Models\Company;
use App\Models\Profile;
use App\Models\ProfileExport;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Exportaciones')]
class ProfileExportCrud extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public Company $company;

    public function mount(Company $company): void
    {
        $this->authorize('viewAny', [Profile::class, $company]);

        $this->company = $company;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => ProfileExport::query()->forCompany($this->company->id))
            ->poll($this->hasExportInProgress() ? '5s' : null)
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i'),
                TextColumn::make('requestedBy.name')->label('Solicitado por')->placeholder('—'),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (ExportStatus $state) => $state->label())
                    ->color(fn (ExportStatus $state) => $state->color()),
                TextColumn::make('total_rows')->label('Perfiles'),
            ])
            ->recordActions([
                Action::make('descargar')
                    ->label('Descargar')
                    ->icon(Heroicon::ArrowDownTray)
                    ->visible(fn (ProfileExport $record) => $record->status === ExportStatus::Completed)
                    ->url(fn (ProfileExport $record) => route('companies.profile-exports.download', [$this->company, $record]))
                    ->openUrlInNewTab(),
            ]);
    }

    protected function hasExportInProgress(): bool
    {
        return ProfileExport::forCompany($this->company->id)
            ->whereIn('status', [ExportStatus::Pending, ExportStatus::Processing])
            ->exists();
    }

    public function render(): View
    {
        return view('livewire.profiles.profile-export-crud');
    }
}
