<?php

namespace Paymenter\Extensions\Others\BloxentOffers\Admin\Resources;

use App\Models\ConfigOption;
use App\Models\Price;
use App\Models\Product;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentOffers\Models\Change;

class ChangeResource extends Resource
{
    protected static ?string $model = Change::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-calendar-schedule-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Offers';

    protected static ?string $modelLabel = 'planned price';

    protected static ?string $slug = 'bloxent-offers-prices';

    /** @return array<int, string> */
    public static function prices(): array
    {
        return Price::with('plan.priceable')->get()->filter(fn (Price $one): bool => $one->plan?->priceable instanceof Product || $one->plan?->priceable instanceof ConfigOption)
            ->mapWithKeys(fn (Price $one): array => [$one->id => self::name($one)])->sort()->all();
    }

    public static function name(Price $one): string
    {
        return "{$one->plan->priceable->name}, {$one->plan->name}: $one->price $one->currency_code";
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Select::make('price_id')->label('Price')->options(self::prices(...))->searchable()->required()->live()->afterStateUpdated(fn (Set $set, $state) => $set('price', Price::find($state)?->price)),
            TextInput::make('price')->label('Becomes')->numeric()->required()->minValue(0)->helperText('For new orders. Services that are running keep the price they have.'),
            DateTimePicker::make('at')->label('From')->required()->default(fn () => now()->addDay()->startOfDay()),
            DateTimePicker::make('back_at')->label('Back to the old price')->after('at')->placeholder('It stays')->helperText('Who orders in between keeps the lower price for ever. For a sale on the first bill only, make an offer.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Price')->wrap()->searchable()->description(fn (Change $record): ?string => $record->note),
                TextColumn::make('price')->label('Becomes'),
                TextColumn::make('at')->label('From')->dateTime()->sortable(),
                TextColumn::make('back_at')->label('Back')->dateTime()->placeholder('Stays'),
                TextColumn::make('state')->formatStateUsing(fn (string $state): string => Change::STATES[$state] ?? $state)->color(fn (string $state): string => ['on' => 'success', 'done' => 'success', 'waits' => 'warning'][$state] ?? 'danger'),
            ])
            ->recordActions([EditAction::make()->mutateDataUsing(self::named(...)), DeleteAction::make()]);
    }

    public static function named(array $data): array
    {
        $data['name'] = self::name(Price::with('plan.priceable')->findOrFail($data['price_id']));

        return $data;
    }

    public static function getPages(): array
    {
        return ['index' => ChangeResource\Pages\ManageChanges::route('/')];
    }
}
