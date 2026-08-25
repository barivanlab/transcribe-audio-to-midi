<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sheet Music</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="bg-gray-50 text-gray-800 min-h-screen p-6">

    <div id="transcribe-app" data-id="{{ $id }}" class="max-w-5xl mx-auto">

        <div class="flex items-center justify-between mb-6">
            <h1 class="text-xl font-bold">Sheet Music: {{ $record->original_filename }}</h1>
            <a href="{{ route('transcribe.create') }}" class="text-indigo-600 text-sm hover:underline">↔ New file</a>
        </div>

        <!-- Processing -->
        <div id="processing" class="bg-white rounded-2xl shadow-sm border border-gray-200 p-8">
            <p id="stage" class="text-sm text-gray-600 mb-3">Starting…</p>
            <div class="w-full bg-gray-100 rounded-full h-2.5 overflow-hidden">
                <div id="progress" class="bg-indigo-600 h-2.5 rounded-full transition-all duration-500" style="width:0%"></div>
            </div>
            <p class="text-xs text-gray-400 mt-3">On multi-minute files this process can take one or two minutes.</p>
        </div>

        <!-- Error -->
        <div id="status-error" class="hidden bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 mt-4"></div>

        <!-- Result -->
        <div id="result" class="hidden">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 mb-4">
                <div class="flex flex-wrap items-center gap-4">
                    <div id="audio-controls" class="flex-1 min-w-[240px]"></div>

                    <div class="flex items-center gap-2">
                        <label for="tempo" class="text-sm text-gray-600">Tempo</label>
                        <input id="tempo" type="range" min="50" max="150" value="100" class="w-32">
                        <span id="tempo-val" class="text-sm text-gray-600 w-10 text-center">100%</span>
                    </div>

                    <a id="dl-pdf" href="{{ route('transcribe.download', ['id' => $id, 'type' => 'pdf']) }}"
                       class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm rounded-lg transition">
                        Download PDF
                    </a>
                    <a id="dl-midi" href="{{ route('transcribe.download', ['id' => $id, 'type' => 'mid']) }}"
                       class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm rounded-lg transition">
                        Download MIDI
                    </a>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 overflow-auto">
                <div id="sheet"></div>
            </div>
        </div>

    </div>

</body>
</html>
