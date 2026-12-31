<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Classgroup;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function show(): View
    {
        $today = now();

        return view('home', [
            'classgroups' => Classgroup::query()
                ->orderBy('year')
                ->orderBy('section')
                ->get(),
            'dayLabel' => $today->translatedFormat('l, F j'),
            'selectedGroup' => null,
            'lessonNumber' => null,
            'assignment' => null,
            'hasSearched' => false,
        ]);
    }

    public function lookup(Request $request): View
    {
        $validated = $request->validate([
            'classgroup_id' => ['required', 'string', 'exists:classgroups,group_id'],
            'lesson_number' => ['required', 'integer', 'min:1'],
        ]);
        $today = now();

        $assignment = Assignment::query()
            ->with('classroom.building')
            ->where('classgroup_id', $validated['classgroup_id'])
            ->where('day', $today->dayOfWeekIso)
            ->where('lesson_number', $validated['lesson_number'])
            ->first();

        if ($assignment === null) {
            $request->session()->forget('authorized_map_graph_building');
        } else {
            $request->session()->put(
                'authorized_map_graph_building',
                $assignment->classroom->building->name
            );
        }

        return view('home', [
            'classgroups' => Classgroup::query()
                ->orderBy('year')
                ->orderBy('section')
                ->get(),
            'dayLabel' => $today->translatedFormat('l, F j'),
            'selectedGroup' => $validated['classgroup_id'],
            'lessonNumber' => $validated['lesson_number'],
            'assignment' => $assignment,
            'hasSearched' => true,
        ]);
    }
}
