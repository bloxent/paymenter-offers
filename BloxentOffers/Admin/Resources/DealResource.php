<?php

namespace Paymenter\Extensions\Others\BloxentOffers\Admin\Resources;

use App\Models\Coupon;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Paymenter\Extensions\Others\BloxentOffers\Models\Deal;
use Paymenter\Extensions\Others\BloxentOffers\Models\Group;

class DealResource extends Resource
{
    protected static ?string $model = Deal::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-price-tag-3-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Offers';

    protected static ?string $modelLabel = 'offer';

    protected static ?string $slug = 'bloxent-offers';

    public static function form(Schema $schema): Schema
    {
        $money = config('settings.default_currency');

        return $schema->columns(1)->components([Grid::make(['default' => 1, 'lg' => 2])->schema([
            Section::make('What it is')->schema([
                TextInput::make('title')->required()->maxLength(120)->placeholder('Winter sale'),
                TextInput::make('text')->label('A sentence about it')->maxLength(300),
                // Paymenter's own coupon: it counts prices, bills and renewals.
                Grid::make(2)->relationship('coupon')->schema([
                    TextInput::make('code')->required()->maxLength(60)->alphaDash()->default(fn (): string => Str::upper(Str::random(8)))->unique(Coupon::class, 'code', ignoreRecord: true)->helperText('Customers see it in the cart, and it is in the link.'),
                    Select::make('type')->options(['percentage' => 'Percent', 'fixed' => 'Amount, for each item'])->default('percentage')->required()->live()->selectablePlaceholder(false),
                    TextInput::make('value')->label('How much less')->numeric()->required()->minValue(0.01)->maxValue(fn (Get $get): int => $get('type') === 'fixed' ? 1000000 : 100)->suffix(fn (Get $get): string => $get('type') === 'fixed' ? $money : '%'),
                    Select::make('applies_to')->label('Less on')->options(['all' => 'Price and setup fee', 'price' => 'The price', 'setup_fee' => 'The setup fee'])->default('all')->required()->selectablePlaceholder(false),
                    TextInput::make('recurring')->label('For how many bills')->integer()->minValue(0)->default(1)->required()->helperText('1 is the first only, 0 is all of them for ever.'),
                    Select::make('products')->label('Only for')->relationship('products', 'name')->multiple()->preload()->placeholder('All products'),
                    DateTimePicker::make('starts_at')->label('From'),
                    DateTimePicker::make('expires_at')->label('Last day')->after('starts_at')->helperText('Good until the end of that day.'),
                    TextInput::make('max_uses')->label('Services in all')->integer()->minValue(1)->placeholder('No limit'),
                    TextInput::make('max_uses_per_user')->label('Services for each person')->integer()->minValue(1)->placeholder('No limit'),
                ]),
            ]),
            Grid::make(1)->schema([
                Section::make('Who gets it')->columns(2)->schema([
                    Toggle::make('is_active')->label('On')->default(true),
                    Toggle::make('by_itself')->label('By itself in the cart')->default(true)->helperText('Off: only with the link or the code.'),
                    Select::make('for')->label('For whom')->options(Deal::FOR)->default('all')->required()->live()->selectablePlaceholder(false),
                    Select::make('group_id')->label('Group')->options(fn () => Group::orderBy('name')->pluck('name', 'id'))->required(fn (Get $get): bool => $get('for') === 'group')->visible(fn (Get $get): bool => $get('for') === 'group'),
                    TextInput::make('least_items')->label('From this many items')->integer()->minValue(0)->maxValue(1000)->default(0)->required(),
                    TextInput::make('least_sum')->label('From this sum')->numeric()->minValue(0)->default(0)->required()->suffix($money)->helperText('Above 0, only for carts in this currency.'),
                ]),
                Section::make('Where it is shown')->columns(2)->schema([
                    Toggle::make('in_bar')->label('In a bar above the page')->columnSpanFull(),
                    Select::make('window')->options(Deal::WINDOW)->default('none')->required()->live()->selectablePlaceholder(false)->helperText('Once, then not for the days you have set.'),
                    TextInput::make('seconds')->integer()->minValue(3)->maxValue(600)->default(20)->visible(fn (Get $get): bool => $get('window') === 'after'),
                    TextInput::make('button')->label('Words on the button')->maxLength(60),
                    TextInput::make('url')->label('Leads to')->maxLength(1000)->placeholder('Its product, or the start page')->rule(fn () => fn ($name, $value, $fail) => blank($value) || preg_match('~^(https?://|/(?![/\\\\]))~i', (string) $value) || $fail('Begin with https:// or with /.')),
                    TextInput::make('sort')->label('Order')->integer()->default(0)->required()->helperText('Of several, the first is shown.'),
                ]),
            ]),
        ])]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->modifyQueryUsing(fn ($query) => $query->with(['coupon' => fn ($q) => $q->withCount('services')]))
            ->columns([
                TextColumn::make('title')->searchable()->description(fn (Deal $record): ?string => $record->coupon?->code),
                TextColumn::make('coupon.value')->label('Less')->formatStateUsing(fn (Deal $record): string => (float) $record->coupon->value.($record->coupon->type === 'percentage' ? ' %' : ' '.config('settings.default_currency'))),
                TextColumn::make('for')->label('For')->formatStateUsing(fn (string $state): string => Deal::FOR[$state] ?? $state)->wrap(),
                TextColumn::make('state')->state(fn (Deal $record): string => ! $record->coupon ? 'Its coupon was deleted' : ($record->runs() ? 'Runs' : (! $record->is_active ? 'Off' : ($record->coupon->starts_at?->isFuture() ? 'From '.$record->coupon->starts_at->isoFormat('lll') : 'Over'))))->color(fn (Deal $record): string => $record->runs() ? 'success' : 'gray'),
                TextColumn::make('coupon.services_count')->label('Services'),
                TextColumn::make('opened')->label('Link opened'),
                ToggleColumn::make('is_active')->label('On')->disabled(fn (Deal $record): bool => ! auth()->user()->can('update', $record)),
            ])
            ->recordActions([
                Action::make('link')->label('Link')->icon('ri-link')->color('gray')->visible(fn (Deal $record): bool => $record->coupon !== null)->modalHeading('The link to this offer')->modalSubmitAction(false)->modalCancelActionLabel('Close')
                    ->schema([TextInput::make('link')->hiddenLabel()->readOnly()->default(fn (Deal $record): string => $record->link())->copyable()]),
                EditAction::make(),
                DeleteAction::make()->modalDescription('Its code ends as well. Services that were bought with it keep what they were promised.'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => DealResource\Pages\ListDeals::route('/'), 'create' => DealResource\Pages\CreateDeal::route('/create'), 'edit' => DealResource\Pages\EditDeal::route('/{record}/edit')];
    }
}
