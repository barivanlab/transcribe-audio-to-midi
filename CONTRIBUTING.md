# Contributing

Thanks for your interest in improving **transcribe-audio-to-midi**! Contributions
of all kinds are welcome: bug reports, feature ideas, documentation, and code.

## Getting started

1. Fork and clone the repository.
2. Follow the [installation steps in the README](README.md#installation).
3. Create a new branch for your change: `git checkout -b fix/short-description`.

## Reporting issues

- Search [existing issues](../../issues) before opening a new one.
- Include your OS, Python version, the audio format you used, and the
  `storage/app/transcriptions/<id>/pipeline.log` output when relevant.

## Pull requests

- Keep changes focused and atomic.
- Run the test suite (`composer test`) and `./vendor/bin/pint` before pushing.
- Update the README and CHANGELOG when your change affects usage.
- By contributing you agree your work is released under the [MIT License](LICENSE).

## Development notes

- The transcription pipeline lives in `scripts/python/transcribe.py`. It is
  intentionally dependency-light and called as a detached subprocess by
  `TranscriptionController`.
- The interactive sheet view is rendered in the browser with
  [abcjs](https://paulrosen.github.io/abcjs/) (`resources/js/transcribe.js`).
- Keep user-facing strings in English so the project stays consistent for
  contributors worldwide.

## Code of conduct

Be respectful and constructive. We want this to be a welcoming project for
musicians and developers alike.
