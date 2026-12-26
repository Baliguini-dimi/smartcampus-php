<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Program;
use App\Models\School;
use App\Models\User;
use App\Support\CurrentSchool;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** Two small invented schools: one works, the other one's subscription has ended. */
class SmallSchoolsSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['École des Lagunes', 'Lagunes', 'Grand-Bassam', 8], ['Institut du Fromager', 'Fromager', 'Bouaké', -1]] as [$name, $short, $city, $months]) {
            $school = School::create(['name' => $name, 'short_name' => $short, 'slug' => Str::slug($short), 'city' => $city, 'subscription_expires_on' => today()->addMonths($months)]);
            $member = new User(['name' => "Direction $short", 'email' => 'direction@'.Str::slug($short).'.example.test', 'password' => Hash::make(Str::random(40))]);
            $member->forceFill(['role' => Role::Director, 'school_id' => $school->id])->save();

            app(CurrentSchool::class)->during($school, function () {
                $start = today()->startOfWeek()->subWeeks(11);
                AcademicYear::create(['label' => $start->year.'-'.($start->year + 1), 'starts_on' => $start, 'ends_on' => $start->copy()->addWeeks(40), 'is_current' => true]);
                Program::create(['name' => 'Gestion commerciale', 'code' => 'GC', 'cycle' => 'bts', 'capacity' => 40, 'is_open' => true])
                    ->levels()->create(['name' => 'BTS 1', 'position' => 1, 'annual_fee' => 350000, 'assigned_fee' => 120000, 'instalments' => 3]);
            });
        }
    }
}
