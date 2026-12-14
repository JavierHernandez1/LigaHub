<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangeLocaleRequest;
use Illuminate\Http\RedirectResponse;

class LocaleController extends Controller
{
    public function __invoke(ChangeLocaleRequest $request): RedirectResponse
    {
        $request->session()->put('locale', $request->validated('locale'));
        $previous = url()->previous();
        $origin = $request->getSchemeAndHttpHost();

        return redirect(str_starts_with($previous, $origin.'/') ? $previous : route('home'));
    }
}
