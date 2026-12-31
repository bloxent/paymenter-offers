<?php

namespace Paymenter\Extensions\Others\BloxentOffers\Admin\Resources\DealResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Paymenter\Extensions\Others\BloxentOffers\Admin\Resources\DealResource;

class EditDeal extends EditRecord
{
    protected static string $resource = DealResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->modalDescription('Its code ends as well. Services that were bought with it keep what they were promised.')];
    }
}
