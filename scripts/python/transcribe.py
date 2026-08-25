#!/usr/bin/env python3
"""
Audio -> MIDI -> MusicXML -> PDF transcription pipeline.

Pipeline:
  1. ffmpeg: convert input audio to mono 16kHz WAV (basic-pitch requirement)
  2. basic-pitch (CLI): audio -> MIDI
  3. music21: MIDI -> MusicXML
  4. MuseScore (CLI): MusicXML -> PDF (printable sheet)

Progress is reported to a status.json file that the web layer polls.
"""
import argparse
import glob
import json
import os
import shutil
import subprocess
import sys


def write_status(status_path, stage, progress=None, message=None, error=None):
    data = {"stage": stage}
    if progress is not None:
        data["progress"] = progress
    if message is not None:
        data["message"] = message
    if error is not None:
        data["error"] = error
    with open(status_path, "w", encoding="utf-8") as f:
        json.dump(data, f, ensure_ascii=False)


def find_executable(*names):
    for name in names:
        path = shutil.which(name)
        if path:
            return path
    return None


def find_basic_pitch():
    # Prefer the console script that ships inside the active venv's bin dir.
    candidate = os.path.join(os.path.dirname(sys.executable), "basic-pitch")
    if os.path.exists(candidate) and os.access(candidate, os.X_OK):
        return candidate
    return find_executable("basic-pitch")


def step_convert_audio(input_path, wav_path, status_path):
    write_status(status_path, "converting", 5, "Converting audio to standard format…")
    cmd = [
        "ffmpeg", "-y", "-i", input_path,
        "-ac", "1", "-ar", "16000", "-vn", wav_path,
    ]
    res = subprocess.run(cmd, capture_output=True, text=True)
    if res.returncode != 0:
        raise RuntimeError("ffmpeg failed:\n" + (res.stderr or "")[:2000])
    if not os.path.exists(wav_path):
        raise RuntimeError("ffmpeg did not produce a WAV file.")
    write_status(status_path, "converting", 20, "Audio ready.")


def step_transcribe(wav_path, work_dir, midi_path, status_path):
    write_status(status_path, "transcribing", 25, "Extracting notes (basic-pitch)…")
    bp = find_basic_pitch()
    if not bp:
        raise RuntimeError("basic-pitch executable not found in venv.")
    cmd = [bp, "--save-midi", work_dir, wav_path]
    res = subprocess.run(cmd, capture_output=True, text=True)
    if res.returncode != 0:
        raise RuntimeError("basic-pitch failed:\n" + (res.stderr or "")[:2000])

    found = glob.glob(os.path.join(work_dir, "*.mid"))
    if not found:
        found = glob.glob(os.path.join(work_dir, "*.midi"))
    if not found:
        raise RuntimeError("basic-pitch did not produce a MIDI file.")
    shutil.move(found[0], midi_path)
    write_status(status_path, "transcribing", 60, "MIDI ready.")


def step_to_musicxml(midi_path, xml_path, status_path):
    write_status(status_path, "to_musicxml", 65, "Building sheet (MusicXML)…")
    try:
        from music21 import converter
    except ImportError as e:
        raise RuntimeError("music21 is not installed: " + str(e))
    score = converter.parse(midi_path)
    score.write("musicxml", fp=xml_path)
    if not os.path.exists(xml_path):
        raise RuntimeError("music21 did not produce a MusicXML file.")
    write_status(status_path, "to_musicxml", 80, "MusicXML ready.")


def step_to_pdf(xml_path, pdf_path, status_path):
    """Render a printable PDF with MuseScore. MuseScore is optional: if it is
    missing or fails, we continue without a PDF (the interactive MusicXML view
    still works)."""
    write_status(status_path, "to_pdf", 85, "Rendering sheet (MuseScore)…")
    ms = find_executable("mscore", "musescore")
    if not ms:
        write_status(
            status_path, "to_pdf", 95,
            "MuseScore not found; skipping PDF (interactive view still available).",
        )
        return False
    cmd = [ms, "-o", pdf_path, xml_path]
    res = subprocess.run(cmd, capture_output=True, text=True)
    if not os.path.exists(pdf_path):
        # MuseScore sometimes exits non-zero yet still produces output; check file.
        if not os.path.exists(pdf_path):
            print("MuseScore failed:\n" + (res.stderr or "")[:2000], file=sys.stderr)
            write_status(
                status_path, "to_pdf", 95,
                "PDF rendering failed; interactive view still available.",
            )
            return False
    write_status(status_path, "to_pdf", 95, "PDF ready.")
    return True


def main():
    parser = argparse.ArgumentParser(description="Transcribe audio to MIDI + sheet music.")
    parser.add_argument("--input", required=True, help="Path to input audio file.")
    parser.add_argument("--output-dir", required=True, help="Directory to write outputs.")
    parser.add_argument("--status-json", required=True, help="Path to status.json for progress.")
    args = parser.parse_args()

    work_dir = args.output_dir
    os.makedirs(work_dir, exist_ok=True)

    wav_path = os.path.join(work_dir, "audio_16k.wav")
    midi_path = os.path.join(work_dir, "result.mid")
    xml_path = os.path.join(work_dir, "result.musicxml")
    pdf_path = os.path.join(work_dir, "result.pdf")

    try:
        write_status(args.status_json, "starting", 0, "Processing started…")
        step_convert_audio(args.input, wav_path, args.status_json)
        step_transcribe(wav_path, work_dir, midi_path, args.status_json)
        step_to_musicxml(midi_path, xml_path, args.status_json)
        step_to_pdf(xml_path, pdf_path, args.status_json)  # PDF is optional
        if not (os.path.exists(midi_path) and os.path.exists(xml_path)):
            raise RuntimeError("MIDI or MusicXML output was not generated.")
        write_status(args.status_json, "done", 100, "Done.", message="Ready.")
    except Exception as e:  # noqa: BLE001
        # If at least MIDI + MusicXML were produced, still mark done (without PDF).
        if os.path.exists(midi_path) and os.path.exists(xml_path):
            write_status(args.status_json, "done", 100, "Done (without PDF).")
        else:
            write_status(args.status_json, "error", None, error=str(e))
            sys.exit(1)


if __name__ == "__main__":
    main()
