<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

/** On the long family page, messages appear next to the button that was pressed, not at the top. */
trait ReturnsToSection
{
    /**
     * @param  callable(): mixed  $action
     * @param  string  $section  id of the element that shows the success message
     * @param  string|null  $errorSection  id of the element that shows the error, if another one
     */
    private function inSection(callable $action, string $status, string $section, ?string $errorSection = null, string $errorBag = 'default'): RedirectResponse
    {
        try {
            $action();
        } catch (ValidationException $e) {
            throw $e->errorBag($errorBag)->redirectTo(route('family.show').'#'.($errorSection ?? $section));
        }

        return redirect()->to(route('family.show').'#'.$section)->with('status', $status);
    }
}
