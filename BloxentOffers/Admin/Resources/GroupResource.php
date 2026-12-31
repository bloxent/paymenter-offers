<?php

namespace Paymenter\Extensions\Others\BloxentOffers\Admin\Resources;

use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentOffers\Models\Deal;
use Paymenter\Extensions\Others\BloxentOffers\Models\Group;

class GroupResource extends Resource
{
    protected static ?string $model = Group::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-group-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Offers';

    protected static ?string $modelLabel = 'group';

    protected static ?string $slug = 'bloxent-offers-groups';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->required()->maxLength(120)->placeholder('Partners'),
            Select::make('users')->label('Put in by hand')->multiple()->relationship('users', 'email')->searchable(['email', 'first_name', 'last_name'])->getOptionLabelFromRecordUsing(fn (User $record): string => "$record->name ($record->email)"),
            TextInput::make('services')->label('By itself: from this many running services')->integer()->minValue(1)->placeholder('Not'),
            TextInput::make('spent')->label('By itself: who has paid this much in all')->numeric()->minValue(0.01)->suffix(config('settings.default_currency'))->placeholder('Not')->helperText('One of them is enough. Who no longer has as many services is out again.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('name')->modifyQueryUsing(fn ($query) => $query->withCount('users'))
            ->columns([TextColumn::make('name')->searchable(), TextColumn::make('users_count')->label('By hand'), TextColumn::make('services')->label('From services')->placeholder('-'), TextColumn::make('spent')->label('From paid')->placeholder('-')])
            ->recordActions([EditAction::make(), DeleteAction::make()->disabled(fn (Group $record): bool => Deal::where('group_id', $record->id)->exists())->tooltip(fn (Group $record): ?string => Deal::where('group_id', $record->id)->exists() ? 'An offer is for this group.' : null)]);
    }

    public static function getPages(): array
    {
        return ['index' => GroupResource\Pages\ManageGroups::route('/')];
    }
}
