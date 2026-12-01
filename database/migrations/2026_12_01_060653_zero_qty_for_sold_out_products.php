<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Sold-out products must have no stock: reset their quantity to 0.
     */
    public function up(): void
    {
        DB::table('products')->where('status', 'sold_out')->update(['qty' => 0]);
    }

    /**
     * Previous quantities are not kept, so there is nothing to restore.
     */
    public function down(): void
    {
        //
    }
};
