<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Products were a single global catalogue: every row carried whichever user
     * happened to create it (the seeders gave each product its own random user),
     * so ownership was meaningless. Products are per user from now on, so the
     * existing rows are handed to the demo owner - the ADMIN_EMAIL account when
     * it exists, otherwise the lowest user id - and slug uniqueness moves from
     * the whole table to (user_id, slug) so two users can use the same slug.
     */
    public function up(): void
    {
        $ownerId = $this->demoOwnerId();

        if ($ownerId) {
            DB::table('products')->update(['user_id' => $ownerId]);
        }

        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->unique(['user_id', 'slug']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'slug']);
            $table->unique(['slug']);
        });
    }

    /**
     * The account that inherits the products that were created before products
     * belonged to a single user.
     */
    protected function demoOwnerId(): ?int
    {
        $adminEmail = env('ADMIN_EMAIL');

        if ($adminEmail) {
            $adminId = DB::table('users')->where('email', $adminEmail)->value('id');

            if ($adminId) {
                return (int) $adminId;
            }
        }

        $firstId = DB::table('users')->min('id');

        return $firstId ? (int) $firstId : null;
    }
};
