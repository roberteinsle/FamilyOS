<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecipeImportRequest;
use App\Models\RecipeImport;
use App\Models\User;
use App\Services\Recipes\Import\RecipeImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Pages for reading a recipe from a link, text or photo; work without JavaScript. */
class RecipeImportController extends Controller
{
    private const RELOAD_SECONDS = 3;

    public function __construct(private RecipeImportService $imports) {}

    public function create(Request $request): View|RedirectResponse
    {
        $user = $this->user($request);
        $member = $user->member()->first();
        if ($member === null) {
            return redirect()->route('family.create');
        }

        return view('recipes.import', [
            'me' => $member,
            'aiAvailable' => $this->imports->aiAvailable($user),
            'imports' => $this->imports->open($user),
            'failed' => null,
        ]);
    }

    public function store(RecipeImportRequest $request): RedirectResponse
    {
        return redirect()->route('recipes.import.show', $this->imports->start($this->user($request), $request->importData(), $request->photo())->id);
    }

    /** Reloads itself while reading, then opens the filled form. */
    public function show(Request $request, string $import): View|RedirectResponse|Response
    {
        $user = $this->user($request);
        $found = $this->imports->find($user, $import);

        return match ($found->status) {
            RecipeImport::READY => redirect()->route('recipes.create', ['import' => $found->id]),
            RecipeImport::READING => response()->view('recipes.importing')->header('Refresh', (string) self::RELOAD_SECONDS),
            default => view('recipes.import', [
                'me' => $user->member,
                'aiAvailable' => $this->imports->aiAvailable($user),
                'imports' => collect(),
                'failed' => $found,
            ]),
        };
    }

    /** The picture found with the recipe, shown before it is saved. */
    public function image(Request $request, string $import): Response
    {
        return response($this->imports->image($this->user($request), $import), 200, [
            'Content-Type' => 'image/webp',
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function destroy(Request $request, string $import): RedirectResponse
    {
        $this->imports->delete($this->user($request), $import);

        return redirect()->route('recipes.import');
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
