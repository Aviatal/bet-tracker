<?php

return [

    /*
     * Tryb demo dla publicznej instancji z fikcyjnymi danymi. Włączaj wyłącznie
     * na osobnej instalacji z własną bazą: codzienny reset kasuje całą bazę.
     */
    'enabled' => (bool) env('DEMO_MODE', false),

    'email' => 'demo@example.com',

];
