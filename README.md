# Transcribe Audio to MIDI & Sheet Music

[![CI](https://github.com/barivanlab/transcribe-audio-to-midi/actions/workflows/ci.yml/badge.svg)](https://github.com/barivanlab/transcribe-audio-to-midi/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)

**Turn any audio recording into playable, printable sheet music — right in your browser.**

`transcribe-audio-to-midi` is a self-hosted web app that converts an audio file
(mp3, wav, m4a, ogg, flac, …) into:

- a **MIDI** file,
- an interactive, **browser-rendered sheet** you can play back, loop, and
  practice at any tempo with note-by-note highlighting (powered by
  [abcjs](https://paulrosen.github.io/abcjs/)), and
- an optional **printable PDF** score (via MuseScore).

It is built on [Laravel](https://laravel.com) for the web layer and
[basic-pitch](https://github.com/spotify/basic-pitch) (Spotify's automatic
music transcription model) plus [music21](https://web.mit.edu/music21/) for the
audio → MIDI → MusicXML pipeline.

---

## Table of contents

- [Use case](#use-case)
- [Features](#features)
- [How it works](#how-it-works)
- [Requirements](#requirements)
- [Installation](#installation)
- [Running the app](#running-the-app)
- [Usage](#usage)
- [Configuration](#configuration)
- [Project structure](#project-structure)
- [Limitations & tips](#limitations--tips)
- [Development](#development)
- [Contributing](#contributing)
- [License](#license)

---

## Use case

You recorded yourself (or someone else) playing an instrument or singing a
melody, and you want the **written notation** — not just the audio. Upload the
file, wait while it is transcribed, then:

- **read** the score in the browser,
- **listen** to a synthesized playback,
- **practice** by looping a section and slowing the tempo down,
- **download** a MIDI (to open in any DAW) or a PDF (to print and play from).

It is aimed at musicians, students, and educators who want a quick,
no-account, self-hosted way to get notation out of audio.

---

## Features

- **Audio → MIDI transcription** using Spotify's `basic-pitch` deep-learning model.
- **MusicXML generation** via `music21` for an editable, standard notation format.
- **Interactive sheet music viewer** in the browser (abcjs) with:
  - play / pause / restart,
  - note-by-note cursor highlighting,
  - tempo control (50%–150%),
  - loop mode for practicing.
- **Printable PDF score** rendered by MuseScore (optional; the app still works
  fully without it).
- **Live progress** — the UI polls a status endpoint and shows the current
  pipeline stage and a progress bar.
- **Multiple input formats** — mp3, wav, m4a, ogg, flac, aac, webm, oga.
- **Configurable Python backend** — point the app at any virtualenv that has
  `basic-pitch` and `music21` installed.
- **MIT licensed** and easy to self-host.

---

## How it works

```
 audio ──(ffmpeg)──▶ mono 16kHz WAV ──(basic-pitch)──▶ MIDI
      ──(music21)──▶ MusicXML ──(MuseScore, optional)──▶ PDF
      ──(abcjs in browser)──▶ interactive, playable sheet
```

1. The browser uploads the audio to a Laravel endpoint.
2. Laravel launches `scripts/python/transcribe.py` as a detached background
   process and stores a UUID-keyed record in the database.
3. The Python script runs the pipeline above, writing progress to a
   `status.json` file after each stage.
4. The browser polls `/transcribe/{id}/status`; when it reports `done`, the page
   fetches the MusicXML and renders it with abcjs.
5. The user can stream playback, adjust tempo, loop, and download MIDI / PDF.

---

## Requirements

| Tool        | Why                                               | Notes                                  |
|-------------|---------------------------------------------------|----------------------------------------|
| PHP ≥ 8.3   | Laravel web app                                   |                                        |
| Composer    | PHP dependencies                                  |                                        |
| Node.js + npm | Frontend build (Vite + Tailwind + abcjs)        |                                        |
| Python 3.11 | Audio pipeline (`basic-pitch` needs TF ≤ 3.11)   | Newer CPython may break TensorFlow     |
| ffmpeg      | Audio conversion to mono 16 kHz WAV               | Required                               |
| MuseScore   | Optional PDF rendering                            | `brew install musescore` (macOS)       |

> **Why Python 3.11?** `basic-pitch` (and its pinned `numpy < 2` / TensorFlow
> backend) is not compatible with the latest Python. 3.11 is the safe choice.

---

## Installation

### 1. Clone the repository

```bash
git clone https://github.com/barivanlab/transcribe-audio-to-midi.git
cd transcribe-audio-to-midi
```

### 2. Set up the Python environment

```bash
python3.11 -m venv scripts/python/venv
./scripts/python/venv/bin/pip install -r scripts/python/requirements.txt
```

### 3. Install MuseScore (optional, for PDF output)

```bash
brew install musescore        # macOS (Homebrew)
# Debian/Ubuntu: sudo apt install musescore
```

### 4. Install PHP & frontend dependencies

```bash
composer install
npm install
```

### 5. Configure environment

```bash
cp .env.example .env
php artisan key:generate
```

Make sure `.env` contains:

```dotenv
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
PYTHON_BIN=scripts/python/venv/bin/python
```

> `PYTHON_BIN` points at the interpreter that has `basic-pitch` and `music21`
> installed. Override it if your virtualenv lives elsewhere.

### 6. Prepare the database

The app uses SQLite. Create the file and run migrations:

```bash
touch database/database.sqlite
php artisan migrate
```

---

## Running the app

You need two processes: the Laravel server and the Vite dev server (or a
production build).

```bash
php artisan serve          # terminal 1 — http://127.0.0.1:8000
npm run dev                # terminal 2 (or: npm run build for production)
```

Open <http://127.0.0.1:8000> and go to **/transcribe**.

> For a production build, run `npm run build` once and serve with your web
> server of choice; the compiled assets land in `public/build`.

---

## Usage

1. Visit **/transcribe** and upload an audio file.
2. Wait for processing (a progress bar and current stage are shown). Multi-minute
   files can take one or two minutes.
3. View the sheet in the browser: press **play** to listen, set the **tempo**
   (50%–150%), enable **loop**, and watch the current note highlight.
4. Download the **PDF** (for printing) or the **MIDI** (to open in a DAW).

---

## Configuration

All app-level config lives in `config/transcribe.php`:

```php
'python_bin' => env('PYTHON_BIN')
    ? base_path(env('PYTHON_BIN'))
    : base_path('scripts/python/venv/bin/python'),
```

Other relevant `.env` values:

| Key           | Default                          | Purpose                                  |
|---------------|----------------------------------|------------------------------------------|
| `DB_CONNECTION` | `sqlite`                      | Database driver                          |
| `DB_DATABASE` | `database/database.sqlite`      | SQLite file path                         |
| `PYTHON_BIN`  | `scripts/python/venv/bin/python`| Interpreter with `basic-pitch`/`music21` |

Upload limits and allowed mime types are defined in
`TranscriptionController::store()` (`max:51200` ≈ 50 MB; mp3, wav, m4a, ogg,
flac, aac, webm, oga).

---

## Project structure

```
app/Http/Controllers/TranscriptionController.php  # upload, status polling, downloads
app/Models/Transcription.php                       # DB record (audio/midi/xml/pdf paths, status)
config/transcribe.php                              # Python interpreter config
resources/views/transcribe/                         # upload + result Blade views
resources/js/transcribe.js                         # abcjs interactive sheet + progress polling
scripts/python/transcribe.py                       # audio → MIDI → MusicXML → PDF pipeline
scripts/python/requirements.txt                    # Python deps (basic-pitch[tf], music21, …)
routes/web.php                                     # /transcribe* routes
```

---

## Limitations & tips

- **Accuracy is not 100%** on dense, polyphonic recordings. Transcription of
  multi-instrument or heavily layered audio can miss or confuse notes. Open the
  exported MIDI/PDF in MuseScore to review and correct.
- **Processing time** scales with audio length; a few minutes of audio may take
  1–2 minutes to transcribe.
- **MuseScore is optional.** If it is not installed (or fails), the pipeline
  still produces MIDI + MusicXML and the interactive view works — only the PDF
  is skipped.
- Best results come from clean, single-instrument or vocal recordings.

---

## Development

```bash
composer test                 # run the Laravel test suite (Pest)
./vendor/bin/pint             # lint/fix PHP style
```

The Python pipeline can also be run directly for debugging:

```bash
./scripts/python/venv/bin/python scripts/python/transcribe.py \
    --input path/to/audio.wav \
    --output-dir storage/app/transcriptions/test \
    --status-json storage/app/transcriptions/test/status.json
```

A synthetic test tone generator is included for quick pipeline checks:

```bash
./scripts/python/venv/bin/python scripts/python/make_test_tone.py
```

---

## Contributing

Pull requests and issues are welcome! See [CONTRIBUTING.md](CONTRIBUTING.md) for
guidelines, and please keep user-facing strings in English.

---

## License

Released under the [MIT License](LICENSE).
