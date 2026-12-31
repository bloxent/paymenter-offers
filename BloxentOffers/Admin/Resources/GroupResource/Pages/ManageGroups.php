<?php

namespace Paymenter\Extensions\Others\BloxentOffers\Admin\Resources\GroupResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Paymenter\Extensions\Others\BloxentOffers\Admin\Resources\GroupResource;

class ManageGroups extends ManageRecords
{
    protected static string $resource = GroupResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New group')];
    }
}
