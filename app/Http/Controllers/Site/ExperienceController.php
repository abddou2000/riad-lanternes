<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Experience;
use Illuminate\Contracts\View\View;

final class ExperienceController extends Controller
{
    public function index(): View
    {
        return view('pages.experiences.index', ['experiences' => Experience::query()->published()->with('media')->get()]);
    }

    public function show(Experience $experience): View
    {
        abort_unless($experience->is_published, 404);
        $experience->load('media');

        return view('pages.experiences.show', ['experience' => $experience]);
    }
}
