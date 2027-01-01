<?php

namespace Paymenter\Extensions\Others\BloxentOffers\Admin\Resources\CalendarResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Paymenter\Extensions\Others\BloxentOffers\Admin\Resources\CalendarResource;
use Paymenter\Extensions\Others\BloxentOffers\Models\Door;

class EditCalendar extends EditRecord
{
    protected static string $resource = CalendarResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('fill')->label('Fill empty doors')->color('gray')->modalHeading('The same behind every empty door')->schema(CalendarResource::behind())->modalSubmitActionLabel('Fill them')->action(function (array $data): void {
                $this->authorizeAccess();
                $done = $this->record->doors()->get()->filter->isEmpty()->each(fn (Door $one) => $one->update(array_intersect_key($data, array_flip(['kind', 'deal_id', 'amount', 'title', 'url', 'most', 'text']))))->count();
                Notification::make()->success()->title("$done doors filled")->send();
                $this->redirect(CalendarResource::getUrl('edit', ['record' => $this->record]));
            }),
            Action::make('look')->label('Look at it')->color('gray')->url(fn (): string => $this->record->url())->openUrlInNewTab(),
            DeleteAction::make()->modalDescription('The doors go with it. Credit and offers that people got stay theirs.'),
        ];
    }
}
