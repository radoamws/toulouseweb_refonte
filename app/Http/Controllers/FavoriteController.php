<?php

namespace App\Http\Controllers;

use App\Models\Classified;
use App\Models\Event;
use App\Models\Favorite;
use App\Models\Listing;
use App\Models\News;
use App\Services\Search\UnifiedSearchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Favoris/liste de suivi (chantier "optimisations" du 26/11/2026, 5e/5) —
 * voir App\Models\Favorite et migration `create_favorites_table`. Protégé
 * par le middleware `auth:editor` (routes/web.php), jamais appelé sans un
 * éditeur authentifié.
 */
class FavoriteController extends Controller
{
    /** 'type' de requête (court, jamais le nom de classe brut) -> modèle — voir App\Services\Search\UnifiedSearchService::TYPES. */
    protected const MODELS = [
        'news' => News::class,
        'event' => Event::class,
        'listing' => Listing::class,
        'classified' => Classified::class,
    ];

    public function index(): View
    {
        $editor = Auth::guard('editor')->user();

        $items = $editor->favorites()->with('favoritable')->latest()->get()
            ->map(fn (Favorite $favorite) => $favorite->favoritable)
            ->filter() // Contenu supprimé entre-temps (favoritable devenu null) : jamais affiché, jamais une erreur.
            ->map(fn ($model) => [
                'type_label' => UnifiedSearchService::TYPES[$model->favoriteType()],
                'title' => $model->title,
                'url' => $model->publicUrl(),
                'image' => match (true) {
                    $model instanceof Listing => $model->getFirstMediaUrl('logo', 'card') ?: null,
                    $model instanceof Classified => $model->getFirstMediaUrl('photos', 'card') ?: null,
                    default => $model->image_url,
                },
            ]);

        return view('editeur.mes-favoris', ['editor' => $editor, 'items' => $items]);
    }

    public function toggle(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'string', 'in:'.implode(',', array_keys(self::MODELS))],
            'id' => ['required', 'integer'],
        ]);

        $modelClass = self::MODELS[$validated['type']];
        $model = $modelClass::findOrFail($validated['id']);
        $editor = Auth::guard('editor')->user();

        $favorite = $editor->favorites()
            ->where('favoritable_type', $model->getMorphClass())
            ->where('favoritable_id', $model->getKey())
            ->first();

        if ($favorite) {
            $favorite->delete();
            $status = 'Retiré de vos favoris.';
        } else {
            $editor->favorites()->create([
                'favoritable_type' => $model->getMorphClass(),
                'favoritable_id' => $model->getKey(),
            ]);
            $status = 'Ajouté à vos favoris.';
        }

        return back()->with('status', $status);
    }
}
