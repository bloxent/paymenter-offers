<?php

namespace Paymenter\Extensions\Others\BloxentOffers\Admin\Resources\ChangeResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Paymenter\Extensions\Others\BloxentOffers\Admin\Resources\ChangeResource;

class ManageChanges extends ManageRecords
{
    protected static string $resource = ChangeResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Plan a price')->mutateDataUsing(ChangeResource::named(...))];
    }
}
