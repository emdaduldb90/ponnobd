<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_redirects', function (Blueprint $table) {
            $table->id();

            // ✅ Store ONLY relative path (no domain), always start with "/"
            // Examples:
            // old_path: "/wsn-venturi-12a-e2808b3517-ac"
            // new_path: "/wsn-venturi-12a-3517-ac"
            $table->string('old_path', 255);
            $table->string('new_path', 255);

            // Optional classification
            $table->string('type', 50)->default('other'); // product/category/blog/page/other

            // 301 recommended for permanent canonical fixes
            $table->unsignedSmallInteger('status_code')->default(301);

            // Monitoring/debugging
            $table->unsignedBigInteger('hits')->default(0);

            $table->timestamps();

            // ✅ Fast lookup + prevent duplicates
            $table->unique(['old_path', 'type'], 'uniq_seo_redirects_oldpath_type');
            $table->index('old_path', 'idx_seo_redirects_oldpath');
            $table->index(['type', 'created_at'], 'idx_seo_redirects_type_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_redirects');
    }
};
