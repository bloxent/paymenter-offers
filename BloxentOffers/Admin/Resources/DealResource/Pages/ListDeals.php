<?php

namespace Paymenter\Extensions\Others\BloxentOffers\Admin\Resources\DealResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Paymenter\Extensions\Others\BloxentOffers\Admin\Resources\DealResource;

class ListDeals extends ListRecords
{
    protected static string $resource = DealResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New offer')];
    }
}
