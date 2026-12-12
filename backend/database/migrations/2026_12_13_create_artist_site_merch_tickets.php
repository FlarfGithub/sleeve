<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Events (concerts/shows)
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('album_id')->constrained()->onDelete('cascade');
            $table->foreignId('artist_id')->constrained()->onDelete('cascade');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('venue');
            $table->string('city');
            $table->string('country')->default('RO');
            $table->timestamp('event_date');
            $table->timestamp('doors_open')->nullable();
            $table->enum('status', ['proposed', 'confirmed', 'cancelled'])->default('proposed');
            $table->decimal('fixed_costs', 10, 2)->default(0);
            $table->timestamp('reservation_deadline')->nullable();
            $table->json('config')->nullable();
            $table->timestamps();

            $table->index(['artist_id', 'event_date']);
            $table->index('status');
        });

        // Ticket tiers
        Schema::create('ticket_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->onDelete('cascade');
            $table->string('name'); // Early Bird, General Admission, VIP
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->integer('capacity');
            $table->integer('sold')->default(0);
            $table->integer('order')->default(0);
            $table->timestamp('sale_start')->nullable();
            $table->timestamp('sale_end')->nullable();
            $table->integer('max_per_order')->default(4);
            $table->json('perks')->nullable(); // ['soundcheck', 'poster', 'meet_greet']
            $table->timestamps();

            $table->index('event_id');
        });

        // Ticket reservations
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->onDelete('cascade');
            $table->foreignId('ticket_tier_id')->constrained()->onDelete('cascade');
            $table->string('reservation_code', 32)->unique();
            $table->string('customer_name');
            $table->string('customer_email');
            $table->integer('quantity');
            $table->decimal('total_price', 10, 2);
            $table->enum('status', ['reserved', 'confirmed', 'cancelled'])->default('reserved');
            $table->timestamp('expires_at')->nullable();
            $table->json('customer_data')->nullable();
            $table->timestamps();

            $table->index(['event_id', 'status']);
            $table->index('customer_email');
            $table->index('reservation_code');
        });

        // Merch products
        Schema::create('merch_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('album_id')->constrained()->onDelete('cascade');
            $table->string('type'); // tshirt, hoodie, poster, vinyl
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->string('currency', 3)->default('EUR');
            $table->json('variants')->nullable(); // sizes, colors
            $table->json('artwork_config')->nullable();
            $table->string('mockup_url')->nullable();
            $table->string('print_file_url')->nullable();
            $table->boolean('available')->default(true);
            $table->boolean('event_pickup')->default(false);
            $table->timestamps();

            $table->index('album_id');
            $table->index('available');
        });

        // City requests (for proposed events)
        Schema::create('city_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artist_id')->constrained()->onDelete('cascade');
            $table->string('city');
            $table->string('country')->default('RO');
            $table->string('email');
            $table->string('name')->nullable();
            $table->text('message')->nullable();
            $table->timestamps();

            $table->index(['artist_id', 'city']);
            $table->index('email');
        });

        // Add site_config to albums table
        Schema::table('albums', function (Blueprint $table) {
            $table->json('site_config')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('albums', function (Blueprint $table) {
            $table->dropColumn('site_config');
        });

        Schema::dropIfExists('city_requests');
        Schema::dropIfExists('merch_products');
        Schema::dropIfExists('reservations');
        Schema::dropIfExists('ticket_tiers');
        Schema::dropIfExists('events');
    }
};
