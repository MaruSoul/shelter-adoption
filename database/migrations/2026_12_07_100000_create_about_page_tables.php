<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Сторінка «Про нас»: вступний текст (у налаштуваннях притулку), лічильники, команда,
 * хвостаті помічники й партнери. Усе редагується в панелі адміністратора.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shelter_settings', function (Blueprint $table) {
            $table->text('about_text')->nullable();
            $table->text('about_text_en')->nullable();
        });

        // Лічильник: автоматичний (знайшли дім, шукають дім, волонтери, роки роботи) або заданий вручну.
        // value – базове значення, яке додається до автоматичного підрахунку; для «років роботи» – рік заснування;
        // для ручного лічильника – саме число.
        Schema::create('about_counters', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 20);
            $table->unsignedInteger('value')->default(0);
            $table->string('label', 120)->nullable(); // порожньо – типовий підпис лічильника
            $table->string('label_en', 120)->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
        });

        // Людина з команди (group = team) або хвостатий помічник притулку (group = pet)
        Schema::create('about_people', function (Blueprint $table) {
            $table->id();
            $table->string('group', 10);
            $table->string('name', 80);
            $table->string('name_en', 80)->nullable();
            $table->string('role', 120)->nullable();
            $table->string('role_en', 120)->nullable();
            $table->string('photo_path')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();

            $table->index(['group', 'is_visible', 'position']);
        });

        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('url')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('note', 160)->nullable();
            $table->string('note_en', 160)->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partners');
        Schema::dropIfExists('about_people');
        Schema::dropIfExists('about_counters');
        Schema::table('shelter_settings', fn (Blueprint $t) => $t->dropColumn(['about_text', 'about_text_en']));
    }
};
