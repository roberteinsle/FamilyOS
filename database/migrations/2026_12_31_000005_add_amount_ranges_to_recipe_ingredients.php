<?php

use App\Services\Recipes\IngredientText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recipe_ingredients', function (Blueprint $table) {
            // Upper end of a range ("1–2 slices"); null for a single amount.
            $table->decimal('amount_max', 10, 2)->nullable()->after('amount');
        });

        // Ranges were kept as text in the name until now.
        DB::table('recipe_ingredients')->whereNull('amount')->whereNull('unit')->where('name', '~', '^[0-9½¼¾⅓⅔⅛]')
            ->select(['id', 'recipe_id', 'name'])->eachById(function (object $row) {
                $read = IngredientText::parse($row->name);

                if ($read['amount_max'] !== null && $read['note'] === null) {
                    unset($read['note']);
                    DB::table('recipe_ingredients')->where('id', $row->id)->update($read);
                    DB::table('recipes')->where('id', $row->recipe_id)->update(['updated_at' => now()]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('recipe_ingredients', fn (Blueprint $table) => $table->dropColumn('amount_max'));
    }
};
