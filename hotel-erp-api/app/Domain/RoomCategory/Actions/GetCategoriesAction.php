<?php

declare(strict_types=1);

namespace App\Domain\RoomCategory\Actions;

use App\Domain\RoomCategory\Models\RoomCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Lists room categories for the current establishment with optional
 * filters (status) and room count.
 */
final class GetCategoriesAction
{
    /**
     * @return LengthAwarePaginator<RoomCategory>
     */
    public function execute(?string $status = null, int $perPage = 20): LengthAwarePaginator
    {
        // Chantier 2 (22 août 2026), trouvé hors périmètre en vérifiant
        // le parcours de réservation : `->with('photos')` ciblait la
        // relation `HasMany` vers `room_category_photos`, supprimée par
        // la migration `2026_08_21_000002_drop_room_category_photos_legacy`
        // au profit du service polymorphe `media_attachments` — cette
        // Action n'avait pas été migrée avec le reste (modèle,
        // contrôleur, UploadPhotoAction, tous cités par la migration
        // comme migrés). Conséquence : `GET establishment/room-categories`
        // levait `RelationNotFoundException` à 100 %, jamais un cas
        // limite — l'écran de création de réservation ne pouvait plus
        // afficher aucune catégorie, casse totale de ce parcours.
        // `RoomCategoryResource` n'expose ni `photos` ni `media` :
        // rien ne consomme cet eager-load, retiré plutôt que substitué.
        return RoomCategory::query()
            ->when($status !== null, fn (Builder $q) => $q->where('status', $status))
            ->withCount('equipment')
            ->orderBy('name')
            ->paginate($perPage);
    }
}
