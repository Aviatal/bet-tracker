<?php

namespace Database\Seeders;

use App\Models\Bet;
use App\Models\Competitor;
use App\Models\Discipline;
use App\Models\EventType;
use App\Models\Selection;
use App\Models\Slip;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Fikcyjne dane dla trybu demo. Losowanie ma stałe ziarno, więc każdy reset daje
 * te same kupony, a jedynie daty przesuwają się względem dzisiejszego dnia.
 */
class DemoSeeder extends Seeder
{
    private const COMPETITORS = [
        'Piłka nożna' => ['Orły Nadrzecze', 'Sokół Dolinowo', 'Wicher Kamienna Góra', 'Huragan Lipowo', 'Granit Borowice', 'Bursztyn Zatokowo', 'Piorun Wrzosów', 'Żubry Puszczańsk'],
        'Koszykówka' => ['Rysie Jeziorany', 'Kometa Brzozów', 'Tytani Stalowo', 'Fala Morskowice'],
        'Siatkówka' => ['Jastrzębie Polanka', 'Meteor Sosnówka', 'Lawina Turnia', 'Iskra Młynary'],
        'Tenis' => ['Adam Zmyślony', 'Borys Wymyślny', 'Cezary Fikcyjny', 'Dawid Przykładowy'],
    ];

    private const EVENT_TYPES = [
        'Wynik meczu' => ['Gospodarz', 'Gość'],
        'Liczba punktów lub goli' => ['Powyżej', 'Poniżej'],
        'Handicap' => ['Gospodarz -1.5', 'Gość +1.5'],
        'Zwycięzca pierwszej części' => ['Gospodarz', 'Gość'],
    ];

    public function run(): void
    {
        abort_unless(config('demo.enabled'), 403, 'DemoSeeder działa tylko w trybie demo.');

        $random = new Randomizer(new Mt19937(2026));

        User::query()->firstOrCreate(
            ['email' => config('demo.email')],
            ['name' => 'Gość demo', 'password' => Str::random(40)],
        );

        $matchups = [];
        foreach (self::COMPETITORS as $disciplineName => $names) {
            $discipline = Discipline::query()->create(['name' => $disciplineName]);
            $competitorIds = array_map(fn (string $name) => Competitor::query()->create(['name' => $name])->id, $names);
            $matchups[] = [$discipline->id, $competitorIds];
        }

        $markets = [];
        foreach (self::EVENT_TYPES as $typeName => $selectionNames) {
            $eventType = EventType::query()->create(['name' => $typeName]);
            foreach ($selectionNames as $selectionName) {
                $selection = Selection::query()->create(['name' => $selectionName, 'event_type_id' => $eventType->id]);
                $markets[] = [$eventType->id, $selection->id];
            }
        }

        $total = 60;
        $pending = 5;

        for ($i = 0; $i < $total; $i++) {
            $isPending = $i >= $total - $pending;
            $createdAt = now()->subDays(intdiv(($total - 1 - $i) * 3, 2))->subMinutes($random->getInt(30, 600));
            $eventsCount = $random->getInt(1, 10) > 7 ? $random->getInt(2, 3) : 1;

            $odds = 1.0;
            for ($j = 0; $j < $eventsCount; $j++) {
                $odds *= $random->getInt(145, 240) / 100;
            }
            $odds = round($odds, 2);

            // Szansa wygranej lekko powyżej wynikającej z kursu, żeby typer był na plusie.
            $status = $random->getInt(1, 1000) <= (int) (1300 / $odds) ? 'won' : 'lost';

            $slip = Slip::query()->create([
                'odds' => $odds,
                'stake' => [20, 30, 50, 100][$random->getInt(0, 3)],
                'status' => $isPending ? 'pending' : $status,
                'played' => $random->getInt(1, 10) <= 8,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            for ($j = 0; $j < $eventsCount; $j++) {
                [$disciplineId, $competitorIds] = $matchups[$random->getInt(0, count($matchups) - 1)];
                [$homeKey, $awayKey] = $random->pickArrayKeys($competitorIds, 2);
                [$eventTypeId, $selectionId] = $markets[$random->getInt(0, count($markets) - 1)];

                Bet::query()->create([
                    'slip_id' => $slip->id,
                    'discipline_id' => $disciplineId,
                    'home_id' => $competitorIds[$homeKey],
                    'away_id' => $competitorIds[$awayKey],
                    'event_type_id' => $eventTypeId,
                    'selection_id' => $selectionId,
                    'is_live' => $random->getInt(1, 10) > 8,
                    'event_date' => $isPending ? now()->addDays($i - ($total - $pending) + 1) : $createdAt->copy()->addHours(3),
                ]);
            }
        }
    }
}
