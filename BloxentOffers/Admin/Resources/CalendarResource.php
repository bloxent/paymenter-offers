<?php

namespace Paymenter\Extensions\Others\BloxentOffers\Admin\Resources;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentOffers\Models\Calendar;
use Paymenter\Extensions\Others\BloxentOffers\Models\Deal;
use Paymenter\Extensions\Others\BloxentOffers\Models\Door;
use Paymenter\Extensions\Others\BloxentOffers\Models\Group;
use Paymenter\Extensions\Others\BloxentOffers\Models\Opened;

class CalendarResource extends Resource
{
    protected static ?string $model = Calendar::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-door-open-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Offers';

    protected static ?string $modelLabel = 'calendar with doors';

    protected static ?string $pluralModelLabel = 'calendars with doors';

    protected static ?string $navigationLabel = 'Doors';

    protected static ?string $slug = 'bloxent-offers-doors';

    /** What lies behind a door. @return array<int, mixed> */
    public static function behind(): array
    {
        $is = fn (string $kind) => fn (Get $get): bool => $get('kind') === $kind;

        return [
            Select::make('kind')->label('What is behind it')->options(Door::KINDS)->default('text')->required()->live()->selectablePlaceholder(false),
            Select::make('deal_id')->label('Offer')->options(fn () => Deal::whereHas('coupon')->orderByDesc('id')->pluck('title', 'id'))->searchable()->visible($is('deal'))->required($is('deal'))->helperText('Turn "By itself in the cart" off for it. Then it is only for people who opened this door.'),
            TextInput::make('amount')->label('Credit')->numeric()->minValue(0.01)->maxValue(10000)->suffix(config('settings.default_currency'))->visible($is('credit'))->required($is('credit')),
            TextInput::make('title')->maxLength(120),
            TextInput::make('url')->label('Where its button leads')->maxLength(1000)->placeholder('/news')->regex('~^(/(?![/\\\\])|https?://)~i')->visible($is('text')),
            TextInput::make('most')->label('For how many people')->integer()->minValue(1)->placeholder('Everybody'),
            Textarea::make('text')->label('A few words')->maxLength(500)->rows(2)->columnSpanFull(),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('The calendar')->columns(['default' => 1, 'lg' => 2])->schema([
                TextInput::make('title')->required()->maxLength(120)->placeholder('24 doors in December'),
                TextInput::make('slug')->label('Address')->required()->maxLength(60)->alphaDash()->prefix('/calendar/')->unique(Calendar::class, 'slug', ignoreRecord: true)->default('december'),
                Textarea::make('text')->label('A few words about it')->maxLength(500)->rows(2)->columnSpanFull(),
                DatePicker::make('starts_on')->label('First door')->required()->default(fn (): string => now()->month === 12 ? now()->addYear()->month(12)->day(1)->toDateString() : now()->month(12)->day(1)->toDateString()),
                TextInput::make('days')->label('Doors')->integer()->required()->minValue(1)->maxValue(31)->default(24)->helperText('One for each day. Fewer doors: the last ones are deleted.'),
                Select::make('for')->label('Who can open them')->options(Deal::FOR)->default('all')->required()->live()->selectablePlaceholder(false)->helperText('Everybody means everybody with an account. With credit behind a door, better only people with a running service.'),
                Select::make('group_id')->label('Group')->options(fn () => Group::orderBy('name')->pluck('name', 'id'))->required(fn (Get $get): bool => $get('for') === 'group')->visible(fn (Get $get): bool => $get('for') === 'group'),
                Toggle::make('catch_up')->label('Doors of days before can still be opened')->default(true),
                Toggle::make('in_menu')->label('In the menu of the shop while it runs')->default(true),
                Toggle::make('is_on')->label('On')->default(true),
            ]),
            Section::make('The doors')->description('Customers never get to know what is behind a door before its day, not even in the code of the page.')->visibleOn('edit')->schema([
                Repeater::make('doors')->hiddenLabel()->relationship('doors', fn ($query) => $query->with('deal'))->addable(false)->deletable(false)->reorderable(false)->collapsed()->columns(['default' => 1, 'lg' => 2])->schema(self::behind())
                    ->itemLabel(fn (array $state): string => 'Door '.($state['number'] ?? '').': '.match ($state['kind'] ?? 'text') {
                        'deal' => ($state['deal_id'] ?? null) ? (Deal::find($state['deal_id'])?->title ?? 'an offer that is gone') : 'nothing yet',
                        'credit' => ($state['amount'] ?? null) ? $state['amount'].' '.config('settings.default_currency').' of credit' : 'nothing yet',
                        default => ($state['title'] ?? null) ?: (($state['text'] ?? null) ?: 'nothing yet'),
                    }),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('starts_on', 'desc')->modifyQueryUsing(fn ($query) => $query->with('doors'))->emptyStateHeading('No calendar yet')->emptyStateDescription('A door for each day, with an offer, credit or a few words behind it. For December, or for the birthday of your shop.')
            ->columns([
                TextColumn::make('title')->description(fn (Calendar $record): string => '/calendar/'.$record->slug),
                TextColumn::make('starts_on')->label('From')->date()->sortable()->description(fn (Calendar $record): string => "$record->days doors"),
                TextColumn::make('empty')->label('Nothing behind it yet')->state(fn (Calendar $record): int => $record->doors->filter->isEmpty()->count())->color(fn (int $state): string => $state ? 'warning' : 'gray'),
                TextColumn::make('opened')->label('Opened')->state(fn (Calendar $record): int => Opened::whereIn('door_id', $record->doors->pluck('id'))->count())->description(fn (Calendar $record): string => Opened::whereIn('door_id', $record->doors->pluck('id'))->distinct()->count('user_id').' people'),
                ToggleColumn::make('is_on')->label('On')->disabled(fn (Calendar $record): bool => ! auth()->user()->can('update', $record)),
            ])
            ->recordActions([
                Action::make('look')->label('Look')->icon('ri-external-link-line')->color('gray')->url(fn (Calendar $record): string => $record->url())->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make()->modalDescription('The doors go with it. Credit and offers that people got stay theirs.'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => CalendarResource\Pages\ListCalendars::route('/'), 'create' => CalendarResource\Pages\CreateCalendar::route('/create'), 'edit' => CalendarResource\Pages\EditCalendar::route('/{record}/edit')];
    }
}
