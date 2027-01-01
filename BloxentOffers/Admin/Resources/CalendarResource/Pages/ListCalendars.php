<?php

namespace Paymenter\Extensions\Others\BloxentOffers\Admin\Resources\CalendarResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Paymenter\Extensions\Others\BloxentOffers\Admin\Resources\CalendarResource;

class ListCalendars extends ListRecords
{
    protected static string $resource = CalendarResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New calendar')];
    }
}
