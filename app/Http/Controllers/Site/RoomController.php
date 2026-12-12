<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Room;
use Illuminate\Contracts\View\View;

final class RoomController extends Controller
{
    public function index(): View
    {
        return view('pages.rooms.index', ['rooms' => Room::query()->published()->with('media')->get()]);
    }

    public function show(Room $room): View
    {
        abort_unless($room->is_published, 404);
        $room->load(['media', 'amenities', 'activeUnits']);

        return view('pages.rooms.show', [
            'room' => $room,
            'others' => Room::query()->published()->whereKeyNot($room->id)->with('media')->limit(3)->get(),
        ]);
    }
}
