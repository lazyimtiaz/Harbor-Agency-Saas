<?php

namespace App\Support;

use Illuminate\Http\RedirectResponse;

class Toast
{
    public static function back(string $message, string $type = 'success'): RedirectResponse
    {
        return back()->with('toast', [
            'type' => $type,
            'message' => $message,
        ]);
    }
}
