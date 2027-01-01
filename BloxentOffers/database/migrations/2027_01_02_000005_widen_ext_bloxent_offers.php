<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ext_bloxent_offers_calendars', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('group_id')->nullable()->constrained('ext_bloxent_offers_groups')->restrictOnDelete();
            $table->string('slug', 60)->unique();
            $table->string('title', 120);
            $table->string('text', 500)->nullable();
            $table->date('starts_on');
            $table->unsignedTinyInteger('days')->default(24);
            $table->string('for', 20)->default('all');
            $table->boolean('catch_up')->default(true);
            $table->boolean('in_menu')->default(true);
            $table->boolean('is_on')->default(true);
            $table->timestamps();
        });
        Schema::create('ext_bloxent_offers_doors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('calendar_id')->constrained('ext_bloxent_offers_calendars')->cascadeOnDelete();
            $table->foreignId('deal_id')->nullable()->constrained('ext_bloxent_offers_deals')->nullOnDelete();
            $table->unsignedTinyInteger('number');
            $table->string('kind', 10)->default('text');
            $table->string('title', 120)->nullable();
            $table->string('text', 500)->nullable();
            $table->string('url', 1000)->nullable();
            $table->decimal('amount', 17, 2)->nullable();
            $table->unsignedInteger('most')->nullable();
            $table->timestamps();
            $table->unique(['calendar_id', 'number']);
        });
        Schema::create('ext_bloxent_offers_opened', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('door_id')->constrained('ext_bloxent_offers_doors')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['door_id', 'user_id']);
        });
    }

    public function down(): void
    {
        foreach (['opened', 'doors', 'calendars'] as $one) {
            Schema::dropIfExists("ext_bloxent_offers_$one");
        }
    }
};
