<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ext_bloxent_offers_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('services')->nullable();
            $table->decimal('spent', 17, 2)->nullable();
            $table->timestamps();
        });
        Schema::create('ext_bloxent_offers_members', function (Blueprint $table): void {
            $table->foreignId('group_id')->constrained('ext_bloxent_offers_groups')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->primary(['group_id', 'user_id']);
        });
        Schema::create('ext_bloxent_offers_deals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('coupon_id')->nullable()->unique()->constrained('coupons')->nullOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('ext_bloxent_offers_groups')->restrictOnDelete();
            $table->string('title');
            $table->string('text', 500)->nullable();
            $table->string('button', 60)->nullable();
            $table->string('url', 1000)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('by_itself')->default(true);
            $table->boolean('in_bar')->default(false);
            $table->string('window', 20)->default('none');
            $table->unsignedInteger('seconds')->default(20);
            $table->string('for', 20)->default('all');
            $table->unsignedInteger('least_items')->default(0);
            $table->decimal('least_sum', 17, 2)->default(0);
            $table->unsignedInteger('opened')->default(0);
            $table->integer('sort')->default(0);
            $table->timestamps();
        });
        Schema::create('ext_bloxent_offers_extras', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->json('beside')->nullable();
            $table->string('text', 300)->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort')->default(0);
            $table->timestamps();
        });
        Schema::create('ext_bloxent_offers_changes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('price_id')->index();
            $table->string('name');
            $table->decimal('price', 17, 2);
            $table->decimal('old_price', 17, 2)->nullable();
            $table->dateTime('at');
            $table->dateTime('back_at')->nullable();
            $table->string('state', 10)->default('waits')->index();
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['ext_bloxent_offers_changes', 'ext_bloxent_offers_extras', 'ext_bloxent_offers_deals', 'ext_bloxent_offers_members', 'ext_bloxent_offers_groups'] as $one) {
            Schema::dropIfExists($one);
        }
    }
};
