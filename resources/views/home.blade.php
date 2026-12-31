<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name', 'Galileo Nav') }}</title>
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="min-h-screen bg-slate-50 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
        <main class="mx-auto flex min-h-screen max-w-3xl flex-col justify-center gap-8 px-4 py-12 sm:px-6">
            <header class="flex flex-col gap-3 text-center">
                <p class="text-sm font-semibold tracking-[0.2em] text-indigo-600 uppercase dark:text-indigo-400">
                    Galileo Nav
                </p>
                <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">
                    Find your classroom
                </h1>
                <p class="text-slate-600 dark:text-slate-400">
                    Choose your classgroup and enter your current lesson number.
                </p>
            </header>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 dark:border-slate-800 dark:bg-slate-900">
                <p class="mb-6 rounded-lg bg-indigo-50 px-4 py-3 text-sm text-indigo-900 dark:bg-indigo-950 dark:text-indigo-200">
                    Today: <span class="font-semibold">{{ $dayLabel }}</span>
                </p>

                <form method="POST" action="{{ route('home.lookup') }}" class="flex flex-col gap-5">
                    @csrf

                    <div class="flex flex-col gap-2">
                        <label for="classgroup_id" class="text-sm font-medium">Classgroup</label>
                        <select
                            id="classgroup_id"
                            name="classgroup_id"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-base shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 dark:border-slate-700 dark:bg-slate-950"
                        >
                            <option value="">Choose your classgroup</option>
                            @foreach ($classgroups as $classgroup)
                                <option
                                    value="{{ $classgroup->group_id }}"
                                    @selected(old('classgroup_id', $selectedGroup ?? '') === $classgroup->group_id)
                                >
                                    {{ $classgroup->group_id }}
                                </option>
                            @endforeach
                        </select>
                        @error('classgroup_id')
                            <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                        @if ($classgroups->isEmpty())
                            <p role="status" class="text-sm text-slate-600 dark:text-slate-400">
                                No classgroups are available yet.
                            </p>
                        @endif
                    </div>

                    <div class="flex flex-col gap-2">
                        <label for="lesson_number" class="text-sm font-medium">Current lesson number</label>
                        <input
                            id="lesson_number"
                            name="lesson_number"
                            type="number"
                            min="1"
                            step="1"
                            required
                            value="{{ old('lesson_number', $lessonNumber ?? '') }}"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-base shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 dark:border-slate-700 dark:bg-slate-950"
                        >
                        @error('lesson_number')
                            <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                        type="submit"
                        @disabled($classgroups->isEmpty())
                        class="rounded-lg bg-indigo-600 px-4 py-3 font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 dark:focus:ring-offset-slate-900"
                    >
                        Find classroom
                    </button>
                </form>
            </section>

            @if ($hasSearched)
                <section aria-live="polite" class="rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm sm:p-8 dark:border-slate-800 dark:bg-slate-900">
                    @if ($assignment)
                        <p class="text-sm font-semibold tracking-wide text-indigo-600 uppercase dark:text-indigo-400">
                            Your classroom
                        </p>
                        <p class="mt-2 text-4xl font-bold">{{ $assignment->classroom->room_id }}</p>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                            Building: {{ $assignment->classroom->building->name }}
                        </p>
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                            {{ $selectedGroup }} · Lesson {{ $lessonNumber }} · {{ $dayLabel }}
                        </p>
                    @else
                        <p class="font-semibold">No classroom assignment found</p>
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                            There is no assignment for {{ $selectedGroup }}, lesson {{ $lessonNumber }}, on {{ $dayLabel }}.
                        </p>
                    @endif
                </section>
            @endif

            @if ($assignment)
                @php($buildingName = $assignment->classroom->building->name)
                <section
                    aria-labelledby="classroom-map-title"
                    class="flex flex-col gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 dark:border-slate-800 dark:bg-slate-900"
                    data-classroom-map-panel
                    data-building="{{ $buildingName }}"
                    data-classroom-id="{{ $assignment->classroom->room_id }}"
                    data-svg-url="{{ asset('storage/maps/' . rawurlencode($buildingName) . '_pub.svg') }}"
                    data-graph-url="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('maps.graph', now()->addMinutes(15), ['building' => $buildingName]) }}"
                >
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <p class="text-sm font-semibold tracking-wide text-indigo-600 uppercase dark:text-indigo-400">
                                Interactive map
                            </p>
                            <h2 id="classroom-map-title" class="mt-1 text-xl font-bold">
                                Classroom floor plan
                            </h2>
                        </div>
                        <div class="flex flex-col gap-2">
                            <label for="map-floor-selector" class="text-sm font-medium">Floor</label>
                            <select
                                id="map-floor-selector"
                                data-map-floor-selector
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 dark:border-slate-700 dark:bg-slate-950"
                            >
                                <option>Loading floors...</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto]">
                        <div class="flex flex-col gap-2">
                            <label for="map-route-start" class="text-sm font-medium">Starting location</label>
                            <select
                                id="map-route-start"
                                data-route-start-selector
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 dark:border-slate-700 dark:bg-slate-950"
                            >
                                <option>Select a starting location</option>
                            </select>
                        </div>
                        <div class="flex flex-col gap-2">
                            <label for="map-route-destination" class="text-sm font-medium">Destination</label>
                            <select
                                id="map-route-destination"
                                data-route-destination-selector
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 dark:border-slate-700 dark:bg-slate-950"
                            >
                                <option>Select a destination</option>
                            </select>
                        </div>
                        <button
                            type="button"
                            data-route-clear
                            class="self-end rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium shadow-sm hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-700 dark:hover:bg-slate-800"
                            disabled
                        >
                            Clear route
                        </button>
                    </div>
                    <p data-route-status role="status" aria-live="polite" class="text-sm text-slate-600 dark:text-slate-400">
                        Choose a starting location and a destination to calculate a route.
                    </p>
                    <p data-map-status role="status" aria-live="polite" class="text-sm text-slate-600 dark:text-slate-400">
                        Loading the floor plan and navigation data...
                    </p>
                    <div
                        data-leaflet-map
                        role="application"
                        aria-label="Interactive classroom floor plan"
                        class="h-[min(70vh,44rem)] min-h-96 w-full overflow-hidden rounded-xl bg-slate-100 dark:bg-slate-800"
                    ></div>
                </section>
            @elseif (! $hasSearched)
                <section aria-labelledby="map-prompt-title" class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <p class="text-sm font-semibold tracking-wide text-indigo-600 uppercase dark:text-indigo-400">
                        Interactive map
                    </p>
                    <h2 id="map-prompt-title" class="mt-2 text-xl font-bold">
                        Look up a classroom to view its floor plan
                    </h2>
                </section>
            @endif
        </main>
    </body>
</html>
