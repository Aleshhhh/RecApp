<?php

declare(strict_types=1);

namespace App\Http\Controllers\Identity;

use App\Http\Controllers\Controller;
use App\Http\Requests\Identity\ResetPasswordRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

final class PasswordResetController extends Controller
{
    public function create(): View
    {
        return view('identity.reset-password');
    }

    public function store(ResetPasswordRequest $request): RedirectResponse
    {
        return back()->with(
            'success',
            'Richiesta di recupero registrata. Se l\'indirizzo è presente, riceverai istruzioni a breve.'
        );
    }
}
