#!/usr/bin/env python3
"""Generate a short monophonic test melody (sine waves) for pipeline testing."""
import math
import struct
import wave

# note name -> frequency (Hz)
NOTES = {
    "C4": 261.63, "D4": 293.66, "E4": 329.63, "F4": 349.23,
    "G4": 392.00, "A4": 440.00, "B4": 493.88, "C5": 523.25,
}

MELODY = ["C4", "E4", "G4", "C5", "G4", "E4", "C4", "D4", "F4", "A4", "G4", "E4"]

SR = 16000
NOTE_SECONDS = 0.45
GAP_SECONDS = 0.05


def main(out_path):
    samples = []
    for note in MELODY:
        f = NOTES[note]
        n = int(SR * NOTE_SECONDS)
        for i in range(n):
            t = i / SR
            # simple envelope to avoid clicks
            env = min(1.0, t / 0.02) * min(1.0, (NOTE_SECONDS - t) / 0.02)
            s = math.sin(2 * math.pi * f * t) * 0.6 * max(0.0, env)
            samples.append(s)
        # short silence gap
        for _ in range(int(SR * GAP_SECONDS)):
            samples.append(0.0)

    with wave.open(out_path, "w") as w:
        w.setnchannels(1)
        w.setsampwidth(2)
        w.setframerate(SR)
        frames = b"".join(struct.pack("<h", int(max(-1, min(1, s)) * 32767)) for s in samples)
        w.writeframes(frames)

    print("wrote", out_path)


if __name__ == "__main__":
    import sys
    main(sys.argv[1] if len(sys.argv) > 1 else "test_melody.wav")
