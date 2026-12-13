<?php

namespace App\Modules\Contracts;

use App\Models\Family;

/**
 * A module that stores data of a family. Every such module must implement
 * this, so a family's export is complete and a deleted family leaves nothing
 * behind (#23). Rows that reference families.id with cascadeOnDelete are
 * removed by the database; purgeFamilyData() handles everything else, such as
 * files on disk. Modules with files (recipe images, #22) extend the export
 * to a ZIP archive when they arrive.
 */
interface HasFamilyData
{
    /**
     * The family's data in this module as JSON-serialisable arrays, in the
     * same shape as the module's API resources. Never secrets (keys,
     * passwords, tokens).
     *
     * @return array<string, mixed>
     */
    public function exportFamilyData(Family $family): array;

    /** Removes what the database cascade does not, right before the family row is deleted. */
    public function purgeFamilyData(Family $family): void;
}
