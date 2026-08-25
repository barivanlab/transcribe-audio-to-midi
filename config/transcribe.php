<?php

return [
    /*
     * Path to the Python interpreter that has basic-pitch / music21 installed
     * (the venv created under scripts/python). Override via PYTHON_BIN in .env.
     */
    'python_bin' => env('PYTHON_BIN')
        ? base_path(env('PYTHON_BIN'))
        : base_path('scripts/python/venv/bin/python'),
];
