<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

/**
 * Seeds the Laikipia administrative hierarchy used by the locations API.
 *
 * The four-part county/sub-county/division/location tuple is the identity of a
 * location, matching the unique index in the migration. sub_locations is stored
 * as a JSON array for the fifth level.
 */
class LocationSeeder extends Seeder
{
    /**
     * Insert each hierarchy row once, then refresh only its sub_locations.
     *
     * updateOrCreate keeps repeated seed runs idempotent: re-seeding will not
     * duplicate locations or reset their IDs, which schools and girls reference.
     */
    public function run(): void
    {
        foreach ($this->locations() as $location) {
            Location::query()->updateOrCreate(
                [
                    'county' => $location['county'],
                    'sub_county' => $location['sub_county'],
                    'division' => $location['division'],
                    'location' => $location['location'],
                ],
                ['sub_locations' => $location['sub_locations']],
            );
        }
    }

    /**
     * The Laikipia County administrative hierarchy.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function locations(): array
    {
        return [
            // Laikipia East Sub-County
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia East', 'division' => 'Central', 'location' => 'Nanyuki', 'sub_locations' => ['Majengo', 'Thingithu']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia East', 'division' => 'Central', 'location' => 'Segera', 'sub_locations' => ['Ngarengiro', 'Segera']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia East', 'division' => 'Central', 'location' => 'Nturukuma', 'sub_locations' => ['Likii', 'Nturukuma']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia East', 'division' => 'Central', 'location' => 'Impala', 'sub_locations' => ['Rugutu']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia East', 'division' => 'Daiga', 'location' => 'Umande', 'sub_locations' => ['Umande', 'Kalalu', 'Nyariginu']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia East', 'division' => 'Daiga', 'location' => 'Ethi', 'sub_locations' => ['Ngenia', 'Chumvi', 'Ethi']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia East', 'division' => 'Daiga', 'location' => 'Muramati', 'sub_locations' => ['Naibor', 'Mukima', 'Kimugandura']],

            // Laikipia Central Sub-County
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia Central', 'division' => 'Lamuria', 'location' => 'Sirima', 'sub_locations' => ['Karugu', 'Muhonia', 'Mutaro']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia Central', 'division' => 'Lamuria', 'location' => 'Lamuria', 'sub_locations' => ['Lamuria', 'Mwiremia']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia Central', 'division' => 'Lamuria', 'location' => 'Mathingira', 'sub_locations' => ['Mathingira', 'Tetu', 'Baraka']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia Central', 'division' => 'Lamuria', 'location' => 'Bahati', 'sub_locations' => ['Rehema', 'Bahati', 'Furaha']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia Central', 'division' => 'Sweetwaters', 'location' => 'Marura', 'sub_locations' => ['Marura']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia Central', 'division' => 'Tigithi', 'location' => 'Tigithi', 'sub_locations' => ['Matanya']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia Central', 'division' => 'Munyaka', 'location' => 'Wiyumiririe', 'sub_locations' => ['Wiyumirire']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia Central', 'division' => 'Munyaka', 'location' => 'Ngobit', 'sub_locations' => ['Kariguini', 'Ruai']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia Central', 'division' => 'Munyaka', 'location' => 'Mwituria', 'sub_locations' => ['Withare', 'Wamura']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia Central', 'division' => 'Munyaka', 'location' => 'Nyambogishi', 'sub_locations' => ['Suguroi', 'Shalom', 'Nyambogishi']],

            // Laikipia North Sub-County
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia North', 'division' => 'Mukogodo', 'location' => 'Mukogondo', 'sub_locations' => ['Mukogondo']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia North', 'division' => 'Mukogodo', 'location' => 'Makurian', 'sub_locations' => ['Makuria', 'Arjijo']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia North', 'division' => 'Mukogodo', 'location' => 'Mumonyot', 'sub_locations' => ['Seek', 'Mumonyot']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia North', 'division' => 'Mukogodo', 'location' => 'Ilpolei', 'sub_locations' => ['Ilpolei']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia North', 'division' => 'Mukogodo', 'location' => 'Sieku', 'sub_locations' => ['Sieku']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia North', 'division' => 'Mukogodo', 'location' => 'Ilngwesi', 'sub_locations' => ['Sangaa', 'Ngarendare']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia North', 'division' => 'Kirimon', 'location' => 'Ilmotiok', 'sub_locations' => ['Ilmotiok', 'Impala']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia North', 'division' => 'Kirimon', 'location' => 'Kimanjo', 'sub_locations' => ['Tula']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia North', 'division' => 'Kirimon', 'location' => 'Orbosoit', 'sub_locations' => ['Kirimon', 'Ewaso']],

            // Nyahururu Sub-County
            ['county' => 'Laikipia', 'sub_county' => 'Nyahururu', 'division' => 'Nyahururu', 'location' => 'Nyahururu', 'sub_locations' => ['Ndunyu', 'Manguo']],
            ['county' => 'Laikipia', 'sub_county' => 'Nyahururu', 'division' => 'Nyahururu', 'location' => 'Igwamiti', 'sub_locations' => ['Losongwa', 'Shemanei']],
            ['county' => 'Laikipia', 'sub_county' => 'Nyahururu', 'division' => 'Nyahururu', 'location' => 'Maina', 'sub_locations' => ['Maina', 'Ndururumo']],
            ['county' => 'Laikipia', 'sub_county' => 'Nyahururu', 'division' => 'Nyahururu', 'location' => 'Mutitu', 'sub_locations' => ['Ngoru', 'Uaso Narok']],
            ['county' => 'Laikipia', 'sub_county' => 'Nyahururu', 'division' => 'Nyahururu', 'location' => 'Mahianyu', 'sub_locations' => ['Mahianyu', 'Kiandege']],
            ['county' => 'Laikipia', 'sub_county' => 'Nyahururu', 'division' => 'Marmanet', 'location' => 'Marmanet', 'sub_locations' => ['Oljabet', 'Bondeni']],
            ['county' => 'Laikipia', 'sub_county' => 'Nyahururu', 'division' => 'Marmanet', 'location' => 'Salama', 'sub_locations' => ['Pesi', 'Salama', 'Muruku']],
            ['county' => 'Laikipia', 'sub_county' => 'Nyahururu', 'division' => 'Marmanet', 'location' => 'Gatero', 'sub_locations' => ['Munanda', 'Kaiti']],
            ['county' => 'Laikipia', 'sub_county' => 'Nyahururu', 'division' => 'Marmanet', 'location' => 'Siron', 'sub_locations' => ['Siron', 'Kwa Wanjiku']],
            ['county' => 'Laikipia', 'sub_county' => 'Nyahururu', 'division' => 'Gituamba', 'location' => 'Gituamba', 'sub_locations' => ['Kiambogo', 'Karandi']],
            ['county' => 'Laikipia', 'sub_county' => 'Nyahururu', 'division' => 'Gituamba', 'location' => 'Muthengera', 'sub_locations' => ['Kundarila', 'Muthengera']],
            ['county' => 'Laikipia', 'sub_county' => 'Nyahururu', 'division' => 'Gituamba', 'location' => 'Kiambogo', 'sub_locations' => ['Thingio', 'Siria']],
            ['county' => 'Laikipia', 'sub_county' => 'Nyahururu', 'division' => 'Ngarua', 'location' => 'Kinamba', 'sub_locations' => ['Ndndika', 'Kinamba']],
            ['county' => 'Laikipia', 'sub_county' => 'Nyahururu', 'division' => 'Ngarua', 'location' => 'Mithiga', 'sub_locations' => ['Mithiga', 'Njorua']],
            ['county' => 'Laikipia', 'sub_county' => 'Nyahururu', 'division' => 'Ngarua', 'location' => 'Matwiku', 'sub_locations' => ['Mwenje', 'Mutitu']],

            // Laikipia West Sub-County
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia West', 'division' => 'Rumuruti', 'location' => 'Sosian', 'sub_locations' => ['Sosian', 'Maundu ni Meri']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia West', 'division' => 'Rumuruti', 'location' => 'Rumuruti', 'sub_locations' => ['Rumuruti Township', 'Mutamaiyu']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia West', 'division' => 'Rumuruti', 'location' => 'Ndurumo', 'sub_locations' => ['Ndurumo', 'Kagaa']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia West', 'division' => 'Rumuruti', 'location' => 'Thome', 'sub_locations' => ['Thome', 'Mathira']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia West', 'division' => 'Rumuruti', 'location' => 'Lorieni', 'sub_locations' => ['Lorieni']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia West', 'division' => 'Rumuruti', 'location' => 'Mutara', 'sub_locations' => ['Mutara', 'Kiamariga']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia West', 'division' => 'Muhotetu', 'location' => 'Melwa', 'sub_locations' => ['Murichu', 'Melwa']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia West', 'division' => 'Muhotetu', 'location' => 'Karaba', 'sub_locations' => ['Karaba', 'Kabage']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia West', 'division' => 'Muhotetu', 'location' => 'Muhotetu', 'sub_locations' => ['Muhotetu', 'Chunguti']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia West', 'division' => 'Sipili', 'location' => 'Wangwachi', 'sub_locations' => ['Kabati', 'Kiriko']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia West', 'division' => 'Sipili', 'location' => 'Sipili', 'sub_locations' => ['Dimcom', 'Kaharati']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia West', 'division' => 'Ol-moran', 'location' => 'Ol-moran', 'sub_locations' => ['Olmoran', 'Kahuho']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia West', 'division' => 'Ol-moran', 'location' => 'Lonyiek', 'sub_locations' => ['Lonyiek', 'Magadi', 'Kariwo']],
            ['county' => 'Laikipia', 'sub_county' => 'Laikipia West', 'division' => 'Ol-moran', 'location' => 'Kirima', 'sub_locations' => ['Ndonyoloip', 'Githima']],
        ];
    }
}
