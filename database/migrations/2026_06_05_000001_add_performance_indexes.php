<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Index on books.status for workflow queries (submit/approve/publish filters)
        Schema::table('books', function (Blueprint $table) {
            $table->index('status');
            $table->index(['user_id', 'status']);
        });

        // Index on chapters.order_index for ordered listing
        Schema::table('chapters', function (Blueprint $table) {
            $table->index(['book_id', 'order_index']);
        });

        // Index on pages.page_number for ordered listing
        Schema::table('pages', function (Blueprint $table) {
            $table->index(['chapter_id', 'page_number']);
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['user_id', 'status']);
        });

        Schema::table('chapters', function (Blueprint $table) {
            $table->dropIndex(['book_id', 'order_index']);
        });

        Schema::table('pages', function (Blueprint $table) {
            $table->dropIndex(['chapter_id', 'page_number']);
        });
    }
};
