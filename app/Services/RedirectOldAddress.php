<?php

namespace App\Services;

use App\Models\Redirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Sends a visitor of a page that is gone on to where the redirects table says it went.
 * It is only asked once a request has ended in "not found", so content that exists is never moved.
 */
class RedirectOldAddress
{
    public function __invoke(Request $request): ?RedirectResponse
    {
        if (! ($request->isMethod('GET') || $request->isMethod('HEAD'))
            || $request->expectsJson()
            || $request->hasHeader('X-Livewire')) {
            return null;
        }

        $path = '/'.trim(rawurldecode($request->getPathInfo()), '/');

        $redirect = Redirect::query()->where('from_path', $path)->first();

        if ($redirect === null || rtrim((string) parse_url($redirect->to_path, PHP_URL_PATH), '/') === rtrim($path, '/')) {
            return null;
        }

        $query = $request->server->getString('QUERY_STRING');
        $separator = str_contains($redirect->to_path, '?') ? '&' : '?';

        return redirect()->to($redirect->to_path.($query === '' ? '' : $separator.$query), $redirect->status_code);
    }
}
