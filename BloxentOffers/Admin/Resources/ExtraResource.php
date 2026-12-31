<?php

namespace Paymenter\Extensions\Others\BloxentOffers\Admin\Resources;

use App\Models\Product;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentOffers\Models\Extra;

class ExtraResource extends Resource
{
    protected static ?string $model = Extra::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-add-box-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Offers';

    protected static ?string $modelLabel = 'suggestion';

    protected static ?string $slug = 'bloxent-offers-suggestions';

    public static function form(Schema $schema): Schema
    {
        $products = fn () => Product::orderBy('name')->pluck('name', 'id');

        return $schema->columns(1)->components([
            Select::make('product_id')->label('Suggest')->options($products)->searchable()->required(),
            Select::make('beside')->label('When one of these is in the cart')->options($products)->multiple()->placeholder('Whatever it is'),
            TextInput::make('text')->label('A sentence about it')->maxLength(200)->placeholder('Your friends can talk while they play.'),
            TextInput::make('sort')->label('Order')->integer()->default(0)->required(),
            Toggle::make('is_active')->label('On')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort')->modifyQueryUsing(fn ($query) => $query->with('product'))
            ->columns([
                TextColumn::make('product.name')->label('Suggests')->description(fn (Extra $record): ?string => $record->text),
                TextColumn::make('goes')->label('With')->state(fn (Extra $record): string => $record->beside ? Product::whereKey($record->beside)->pluck('name')->implode(', ') : 'Whatever is in the cart')->wrap(),
                ToggleColumn::make('is_active')->label('On')->disabled(fn (Extra $record): bool => ! auth()->user()->can('update', $record)),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ExtraResource\Pages\ManageExtras::route('/')];
    }
}
