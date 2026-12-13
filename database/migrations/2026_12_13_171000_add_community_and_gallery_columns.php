<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('words', 'category')) {
            Schema::table('words', function (Blueprint $table): void {
                $table->string('category', 30)->default('general')->after('difficulty');
                $table->index('category', 'idx_words_category');
            });

            $categoryMap = [
                'animals' => ['Cat', 'Dog', 'Fish', 'Bird', 'Butterfly', 'Duck', 'Frog', 'Penguin', 'Giraffe', 'Elephant', 'Octopus', 'Dinosaur', 'Flamingo', 'Chameleon', 'Peacock', 'Hedgehog', 'Jellyfish'],
                'food' => ['Apple', 'Banana', 'Cake', 'Cookie', 'Ice Cream', 'Pizza', 'Hamburger', 'Taco', 'Donut', 'Popcorn'],
                'nature' => ['Sun', 'Moon', 'Star', 'Tree', 'Flower', 'Cloud', 'Rain', 'Snowman', 'Rainbow', 'Volcano', 'Cactus', 'Campfire', 'Waterfall', 'Tornado', 'Avalanche', 'Solar Eclipse', 'Coral Reef', 'Windmill'],
                'objects' => ['House', 'Car', 'Boat', 'Hat', 'Shoe', 'Cup', 'Book', 'Key', 'Ball', 'Clock', 'Chair', 'Bed', 'Door', 'Glasses', 'Candle', 'Balloon', 'Bicycle', 'Guitar', 'Umbrella', 'Backpack', 'Suitcase', 'Traffic Light', 'Firetruck', 'Ambulance', 'Submarine', 'Anchor', 'Surfboard', 'Skateboard', 'Lighthouse', 'Pyramid', 'Castle', 'Treehouse', 'Parachute', 'Trampoline', 'Treadmill', 'Zip Line', 'Boomerang', 'Catapult', 'Sandcastle', 'Greenhouse', 'Aquarium', 'Pinata', 'Marionette', 'Origami', 'Accordion', 'Saxophone', 'Vending Machine'],
                'tech' => ['Camera', 'Microphone', 'Headphones', 'Laptop', 'Telescope', 'Compass', 'Helicopter', 'Rocket', 'Robot', 'Microscope', 'Hang Glider', 'Space Station', 'Time Machine', 'Constellation', 'Typewriter', 'Ferris Wheel', 'Rollercoaster'],
                'movies' => ['Smile', 'Ghost', 'Crown', 'Heart', 'Treasure', 'Pirate', 'Knight', 'Mermaid', 'Astronaut', 'Sphinx', 'Scarecrow'],
            ];

            foreach ($categoryMap as $category => $words) {
                DB::table('words')->whereIn('word', $words)->update(['category' => $category]);
            }
        }

        Schema::table('rooms', function (Blueprint $table): void {
            if (! Schema::hasColumn('rooms', 'is_public')) {
                $table->boolean('is_public')->default(false)->after('status');
            }
            if (! Schema::hasColumn('rooms', 'room_name')) {
                $table->string('room_name', 60)->nullable()->after('is_public');
            }
            if (! Schema::hasColumn('rooms', 'word_category')) {
                $table->string('word_category', 30)->default('all')->after('word_difficulty');
            }
            if (! Schema::hasColumn('rooms', 'custom_words')) {
                $table->text('custom_words')->nullable()->after('word_category');
            }
            if (! Schema::hasColumn('rooms', 'used_custom_words')) {
                $table->text('used_custom_words')->nullable()->after('used_word_ids');
            }
        });

        Schema::table('rounds', function (Blueprint $table): void {
            if (! Schema::hasColumn('rounds', 'custom_word')) {
                $table->string('custom_word', 60)->nullable()->after('word_id');
            }
            if (! Schema::hasColumn('rounds', 'custom_word_options')) {
                $table->text('custom_word_options')->nullable()->after('word_options');
            }
        });
    }

    public function down(): void
    {
        Schema::table('rounds', function (Blueprint $table): void {
            $drop = array_values(array_filter(['custom_word', 'custom_word_options'], static fn (string $col): bool => Schema::hasColumn('rounds', $col)));
            if (! empty($drop)) {
                $table->dropColumn($drop);
            }
        });

        Schema::table('rooms', function (Blueprint $table): void {
            $drop = array_values(array_filter(['is_public', 'room_name', 'word_category', 'custom_words', 'used_custom_words'], static fn (string $col): bool => Schema::hasColumn('rooms', $col)));
            if (! empty($drop)) {
                $table->dropColumn($drop);
            }
        });

        if (Schema::hasColumn('words', 'category')) {
            Schema::table('words', function (Blueprint $table): void {
                $table->dropIndex('idx_words_category');
                $table->dropColumn('category');
            });
        }
    }
};
