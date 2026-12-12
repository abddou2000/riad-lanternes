<?php

declare(strict_types=1);

namespace App\Filament\Resources\RoomBlocks\Pages;

use App\Actions\Rooms\BlockRoomUnit;
use App\Domain\Availability\StayPeriod;
use App\Domain\Booking\BookingException;
use App\Filament\Resources\RoomBlocks\RoomBlockResource;
use App\Models\RoomUnit;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class CreateRoomBlock extends CreateRecord
{
    protected static string $resource = RoomBlockResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(BlockRoomUnit::class)->handle(
                RoomUnit::query()->findOrFail($data['room_unit_id']),
                new StayPeriod($data['starts_on'], $data['ends_on'], 366),
                $data['reason'] ?? null,
                Auth::id(),
            );
        } catch (BookingException|InvalidArgumentException $e) {
            Notification::make()->title('Blocage impossible')->body($e->getMessage())->danger()->send();
            throw new Halt;
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
