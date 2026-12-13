<?php

namespace Database\Seeders;

use App\Enums\WordDifficulty;
use App\Models\Word;
use Illuminate\Database\Seeder;

class WordSeeder extends Seeder
{
    public function run(): void
    {
        $categoryMap = [
            'animals' => ['Cat', 'Dog', 'Fish', 'Bird', 'Butterfly', 'Duck', 'Frog', 'Penguin', 'Giraffe', 'Elephant', 'Octopus', 'Dinosaur', 'Flamingo', 'Chameleon', 'Peacock', 'Hedgehog', 'Jellyfish'],
            'food' => ['Apple', 'Banana', 'Cake', 'Cookie', 'Ice Cream', 'Pizza', 'Hamburger', 'Taco', 'Donut', 'Popcorn'],
            'nature' => ['Sun', 'Moon', 'Star', 'Tree', 'Flower', 'Cloud', 'Rain', 'Snowman', 'Rainbow', 'Volcano', 'Cactus', 'Campfire', 'Waterfall', 'Tornado', 'Avalanche', 'Solar Eclipse', 'Coral Reef', 'Windmill'],
            'objects' => ['House', 'Car', 'Boat', 'Hat', 'Shoe', 'Cup', 'Book', 'Key', 'Ball', 'Clock', 'Chair', 'Bed', 'Door', 'Glasses', 'Candle', 'Balloon', 'Bicycle', 'Guitar', 'Umbrella', 'Backpack', 'Suitcase', 'Traffic Light', 'Firetruck', 'Ambulance', 'Submarine', 'Anchor', 'Surfboard', 'Skateboard', 'Lighthouse', 'Pyramid', 'Castle', 'Treehouse', 'Parachute', 'Trampoline', 'Treadmill', 'Zip Line', 'Boomerang', 'Catapult', 'Sandcastle', 'Greenhouse', 'Aquarium', 'Pinata', 'Marionette', 'Origami', 'Accordion', 'Saxophone', 'Vending Machine'],
            'tech' => ['Camera', 'Microphone', 'Headphones', 'Laptop', 'Telescope', 'Compass', 'Helicopter', 'Rocket', 'Robot', 'Microscope', 'Hang Glider', 'Space Station', 'Time Machine', 'Constellation', 'Typewriter', 'Ferris Wheel', 'Rollercoaster'],
            'movies' => ['Smile', 'Ghost', 'Crown', 'Heart', 'Treasure', 'Pirate', 'Knight', 'Mermaid', 'Astronaut', 'Sphinx', 'Scarecrow'],
        ];

        $lookup = [];
        foreach ($categoryMap as $cat => $items) {
            foreach ($items as $item) {
                $lookup[$item] = $cat;
            }
        }

        $catalog = [
            WordDifficulty::Easy->value => [
                'Cat', 'Dog', 'Sun', 'Moon', 'Star', 'Tree', 'House', 'Car', 'Apple', 'Banana',
                'Fish', 'Bird', 'Boat', 'Hat', 'Shoe', 'Cup', 'Book', 'Key', 'Ball', 'Flower',
                'Cloud', 'Rain', 'Snowman', 'Cake', 'Cookie', 'Ice Cream', 'Heart', 'Clock', 'Chair', 'Bed',
                'Door', 'Glasses', 'Smile', 'Ghost', 'Crown', 'Candle', 'Balloon', 'Butterfly', 'Duck', 'Frog',
            ],
            WordDifficulty::Medium->value => [
                'Bicycle', 'Guitar', 'Pizza', 'Helicopter', 'Rainbow', 'Volcano', 'Camera', 'Umbrella', 'Penguin', 'Giraffe',
                'Elephant', 'Octopus', 'Rocket', 'Robot', 'Dinosaur', 'Treasure', 'Pirate', 'Knight', 'Mermaid', 'Cactus',
                'Hamburger', 'Taco', 'Donut', 'Popcorn', 'Campfire', 'Surfboard', 'Skateboard', 'Microphone', 'Headphones', 'Laptop',
                'Telescope', 'Compass', 'Backpack', 'Suitcase', 'Traffic Light', 'Firetruck', 'Ambulance', 'Submarine', 'Anchor', 'Flamingo',
            ],
            WordDifficulty::Hard->value => [
                'Astronaut', 'Sphinx', 'Waterfall', 'Lighthouse', 'Rollercoaster', 'Ferris Wheel', 'Microscope', 'Scarecrow', 'Chameleon', 'Peacock',
                'Hedgehog', 'Jellyfish', 'Windmill', 'Pyramid', 'Castle', 'Hang Glider', 'Space Station', 'Time Machine', 'Treehouse', 'Parachute',
                'Trampoline', 'Treadmill', 'Zip Line', 'Boomerang', 'Catapult', 'Tornado', 'Avalanche', 'Solar Eclipse', 'Coral Reef', 'Sandcastle',
                'Greenhouse', 'Aquarium', 'Constellation', 'Pinata', 'Marionette', 'Origami', 'Typewriter', 'Accordion', 'Saxophone', 'Vending Machine',
            ],
        ];

        foreach ($catalog as $difficulty => $words) {
            foreach ($words as $word) {
                Word::query()->updateOrCreate(
                    ['word' => $word],
                    [
                        'difficulty' => $difficulty,
                        'category' => $lookup[$word] ?? 'general',
                    ],
                );
            }
        }
    }
}
