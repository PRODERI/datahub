<?php

namespace App\Livewire\Profiles;

use App\Models\Profile;
use App\Models\ProfileComment;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ProfileCommentsTable extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    #[Locked]
    public Profile $profile;

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->profile->comments()->getQuery())
            ->columns([
                TextColumn::make('comment')->label('Comentario')->wrap(),
                TextColumn::make('user.name')->label('Comercial'),
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i'),
            ])
            ->toolbarActions([
                Action::make('comentar')
                    ->label('Comentar')
                    ->schema([
                        Textarea::make('comment')->label('Comentario')->required(),
                    ])
                    ->action(function (array $data): void {
                        $this->authorize('comment', $this->profile);

                        ProfileComment::create([
                            'profile_id' => $this->profile->id,
                            'user_id' => auth()->id(),
                            'comment' => $data['comment'],
                        ]);
                    }),
            ]);
    }

    public function render(): View
    {
        return view('livewire.profiles.profile-comments-table');
    }
}
