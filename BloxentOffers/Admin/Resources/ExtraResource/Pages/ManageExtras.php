<?php

namespace Paymenter\Extensions\Others\BloxentOffers\Admin\Resources\ExtraResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Paymenter\Extensions\Others\BloxentOffers\Admin\Resources\ExtraResource;

class ManageExtras extends ManageRecords
{
    protected static string $resource = ExtraResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New suggestion')];
    }
}
