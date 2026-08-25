<?php

namespace App\Http\Controllers;

use App\Models\Transcription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

class TranscriptionController extends Controller
{
    public function create()
    {
        return view('transcribe.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'audio' => 'required|file|mimes:mp3,wav,m4a,ogg,flac,aac,webm,oga|max:51200',
        ]);

        $file = $request->file('audio');

        $dir = 'transcriptions/' . Str::uuid()->toString();
        $audioPath = $file->storeAs($dir, 'audio.' . $file->getClientOriginalExtension(), 'local');

        $record = Transcription::create([
            'original_filename' => $file->getClientOriginalName(),
            'audio_path' => $audioPath,
            'status' => 'processing',
        ]);

        $this->launchPipeline($record);

        return redirect()->route('transcribe.show', $record->id);
    }

    public function show($id)
    {
        $record = Transcription::findOrFail($id);

        return view('transcribe.show', [
            'id' => $id,
            'record' => $record,
        ]);
    }

    public function status($id)
    {
        $record = Transcription::findOrFail($id);
        $outDir = Storage::disk('local')->path('transcriptions/' . $id);
        $statusFile = $outDir . '/status.json';

        $data = ['stage' => 'starting', 'status' => $record->status, 'progress' => 0];

        if (file_exists($statusFile)) {
            $parsed = json_decode(file_get_contents($statusFile), true);
            if (is_array($parsed)) {
                $data = array_merge($data, $parsed);
            }
        }

        if (($data['stage'] ?? null) === 'done' && $record->status !== 'done') {
            $this->finalize($record, $outDir);
        } elseif (($data['stage'] ?? null) === 'error' && $record->status !== 'error') {
            $record->status = 'error';
            $record->error_message = $data['error'] ?? 'Unknown processing error.';
            $record->save();
        }

        $data['status'] = $record->status;

        return response()->json($data);
    }

    public function musicxml($id)
    {
        $record = Transcription::findOrFail($id);

        if (!$record->musicxml_path || !Storage::disk('local')->exists($record->musicxml_path)) {
            abort(404);
        }

        return response()->file(Storage::disk('local')->path($record->musicxml_path), [
            'Content-Type' => 'application/vnd.recordare.musicxml+xml',
        ]);
    }

    public function download($id, $type)
    {
        $record = Transcription::findOrFail($id);

        $field = $type === 'pdf' ? 'pdf_path' : 'midi_path';
        $path = $record->$field;

        if (!$path || !Storage::disk('local')->exists($path)) {
            abort(404);
        }

        $ext = $type === 'pdf' ? 'pdf' : 'mid';
        $name = pathinfo($record->original_filename, PATHINFO_FILENAME) . '.' . $ext;

        return response()->download(Storage::disk('local')->path($path), $name);
    }

    protected function finalize(Transcription $record, string $outDir): void
    {
        $map = [
            'midi_path' => 'result.mid',
            'musicxml_path' => 'result.musicxml',
            'pdf_path' => 'result.pdf',
        ];

        foreach ($map as $field => $name) {
            $full = $outDir . '/' . $name;
            if (file_exists($full)) {
                $record->$field = 'transcriptions/' . $record->id . '/' . $name;
            }
        }

        $record->status = 'done';
        $record->save();
    }

    protected function launchPipeline(Transcription $record): void
    {
        $disk = Storage::disk('local');
        $audioFull = $disk->path($record->audio_path);
        $outDir = $disk->path('transcriptions/' . $record->id);
        $statusJson = $outDir . '/status.json';

        if (!file_exists($outDir)) {
            mkdir($outDir, 0755, true);
        }

        $pythonBin = Config::get('transcribe.python_bin');
        $script = base_path('scripts/python/transcribe.py');
        $logFile = $outDir . '/pipeline.log';

        $cmd = sprintf(
            'nohup %s %s --input %s --output-dir %s --status-json %s > %s 2>&1 &',
            escapeshellarg($pythonBin),
            escapeshellarg($script),
            escapeshellarg($audioFull),
            escapeshellarg($outDir),
            escapeshellarg($statusJson),
            escapeshellarg($logFile)
        );

        $process = Process::fromShellCommandline($cmd);
        $process->run();
    }
}
