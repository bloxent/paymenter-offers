<?php

namespace Paymenter\Extensions\Others\BloxentOffers\Admin\Resources\DealResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Paymenter\Extensions\Others\BloxentOffers\Admin\Resources\DealResource;

class CreateDeal extends CreateRecord
{
    protected static string $resource = DealResource::class;

    protected static ?string $title = 'New offer';
}
