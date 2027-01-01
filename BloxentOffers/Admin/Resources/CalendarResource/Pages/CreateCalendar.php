<?php

namespace Paymenter\Extensions\Others\BloxentOffers\Admin\Resources\CalendarResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Paymenter\Extensions\Others\BloxentOffers\Admin\Resources\CalendarResource;

class CreateCalendar extends CreateRecord
{
    protected static string $resource = CalendarResource::class;

    /** The doors are there now: fill them. */
    protected function getRedirectUrl(): string
    {
        return CalendarResource::getUrl('edit', ['record' => $this->record]);
    }

    protected static ?string $title = 'New calendar';
}
