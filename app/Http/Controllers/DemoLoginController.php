<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DemoLoginController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless(config('demo.enabled'), 404);

        Auth::login(User::query()->where('email', config('demo.email'))->firstOrFail());
        $request->session()->regenerate();

        return to_route('dashboard');
    }
}
