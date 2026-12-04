<?php

namespace Database\Seeders;

use App\Models\Location;
use App\Models\School;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Seeds the Laikipia school directory and links each school to a location.
 *
 * Schools are grouped by sub-county in the source list. Location assignment is
 * deterministic where possible (exact name match), then preservative (keep an
 * existing assignment), and only then random within the same sub-county.
 */
class SchoolSeeder extends Seeder
{
    private const COUNTY = 'Laikipia';

    /**
     * Upsert schools and fill any missing location_id from the seeded locations.
     *
     * Loading only the current sub-county's locations guarantees that a random
     * assignment can never cross county/sub-county boundaries. array_unique()
     * protects the school identity key when the source list repeats a name.
     */
    public function run(): void
    {
        foreach ($this->schools() as $subCounty => $names) {
            $locations = Location::query()
                ->where('county', self::COUNTY)
                ->where('sub_county', $subCounty)
                ->get();

            foreach (array_unique($names) as $name) {
                $school = School::query()->firstOrNew([
                    'county' => self::COUNTY,
                    'sub_county' => $subCounty,
                    'name' => $name,
                ]);

                // Assignment order matters: name match wins, then an existing
                // manual link is kept, then a random in-area location is used.
                $school->location_id = $this->resolveLocationId($locations, $name, $school->location_id);
                $school->save();
            }
        }
    }

    /**
     * Decide which location ID a school should use.
     *
     * A name match is most accurate, so it is checked first. If none exists, an
     * already-assigned location is preferred over a new random one so re-running
     * the seeder does not reshuffle manual links. Random selection is only a
     * fallback for schools that have never been linked.
     *
     * @param  Collection<int, Location>  $locations
     */
    private function resolveLocationId(Collection $locations, string $name, ?int $currentLocationId): ?int
    {
        $matchedLocationId = $this->matchLocation($locations, $name);

        if ($matchedLocationId !== null) {
            return $matchedLocationId;
        }

        if ($currentLocationId !== null) {
            return $currentLocationId;
        }

        return $locations->isNotEmpty() ? $locations->random()->id : null;
    }

    /**
     * Match a school name against a location name or any of its sub-locations.
     *
     * Comparison is trimmed and case-insensitive because the school list uses
     * mixed casing (for example "Nanyuki" and "SIPILI PRIMARY"). Only locations
     * already filtered to the school's sub-county are passed in.
     *
     * @param  Collection<int, Location>  $locations
     */
    private function matchLocation(Collection $locations, string $name): ?int
    {
        $needle = mb_strtolower(trim($name));

        foreach ($locations as $location) {
            $candidates = array_merge([$location->location], $location->sub_locations ?? []);

            foreach ($candidates as $candidate) {
                if (mb_strtolower(trim((string) $candidate)) === $needle) {
                    return $location->id;
                }
            }
        }

        return null;
    }

    /**
     * Laikipia County primary schools grouped by sub-county.
     *
     * @return array<string, array<int, string>>
     */
    protected function schools(): array
    {
        return [
            'Laikipia Central' => [
                'BAHATI PRIMARY SCHOOL',
                'BUNGOMA',
                'CHUMA',
                'GITHIRA',
                'IMENTI',
                'IRIUKO',
                'IRURA',
                'KABANGA',
                'KARAI D.E.B PRIMARY',
                'KARIGU INI',
                'KARUNGU',
                'KIAMBIRIRIA',
                'KIBUBUNGI',
                'KIHATO',
                'KIJABE',
                'LAIKIPIA AIR BASE',
                'LECHUGU',
                'MALE',
                'MATANYA',
                'MATHENYA',
                'METHA',
                'MIRERA',
                'MITERO',
                'MOTHER TERESA',
                'MUHONIA',
                'MUKURI',
                'MUNYAKA',
                'MUTARO',
                'MWITURIA',
                'MWIYOGO',
                'NAITURUCHI',
                'NANYUKI DEB',
                'NDURURI',
                'NGOBIT',
                'NGOBIT PRIMARY',
                'NJOGUINI',
                'NYAKIO',
                'NYAMBOGICHI',
                'OL TAFFETA',
                'RIACHO',
                'RUAI',
                'RUTUNGURU',
                'SEGERA',
                'SHALOM CANAN',
                'SIRIMA PRIMARY SCHOOL',
                'SUGUROI',
                'SUGUROI  PRIMARY)',
                'TEMMAKIS PRIMARY',
                'THARUA PRIMARY SCHOOL',
                'Tharua Special School',
                'WAMURA',
                'WATHITUGA',
                'WITHARE',
                'WIYUMIRIRIE',
                'YARD DEB',
            ],
            'Laikipia East' => [
                'BINGWA PRIMARY SCHOOL',
                'Bingwa Special',
                'DAIGA PRIMARY SCHOOL',
                'ENDANA PRIMARY SCHOOL',
                'ERERI BAPTIST',
                'ETHI PRIMARY',
                'GAKEU',
                'JIKAZE',
                'KAIRIGIRE',
                'KALALU',
                'KIRIMARA',
                'LAIRAGWAN',
                'LIKII',
                'LIKII SPECIAL SCHOOL FOR MENTALLY',
                'MBOGO-INI',
                'MIA MOJA',
                'MT KENYA',
                'MUGUMO',
                'MUKIMA',
                'MURAMATI',
                'MURUNGAI',
                'MUTHAIGA',
                'MUTIRITHIA',
                'MWIHOKO',
                'NANYUKI',
                'NANYUKI GARRISON',
                'NANYUKI MUSLIM',
                'NDEMU',
                'NGARENDARE',
                'NGENIA',
                'NKANDO',
                'NTURUKUMA',
                'NYARIGINU',
                'OLOKIRISIAI',
                'OLOTASHA',
                'PCEA NANYUKI GIRLS',
                'SHILOH NAIBOR',
                'SIRAT ECDE/PRIMARY SCHOOL',
                'SIRIMON',
                'ST MOSES',
                'TANGINYEUSI PRIMARY',
                'TETU',
                'THINGITHU',
                'UASO NYIRO',
                'UMANDE',
            ],
            'Laikipia North' => [
                'CHUMVI',
                'DOL DOL PRIMARY',
                'ENAIKISHOMI',
                'EWASO',
                'IL POLEI',
                'ILMOTIOK',
                'KIMANJO PRIMARY',
                'KIWANJA NDEGE',
                'Kiwanja Special',
                'KURI KURI',
                'KURUM',
                'LEKIJI',
                'LUKUSERO',
                'NAIPERERE',
                'NGABOLO PRIMARY',
                'NKILORITI',
                'OL ARIJIJU',
                'OL GIRGIRI',
                'OL JOGI',
                'OL KINYEI',
                'RETETI',
                'SANGA',
                'SARAMBA',
                'SEEK',
                'SHERSTON MUSUL MUKOGODO',
                'SIEKU',
                'SOIT OUNDO',
                'TANGI NYEUSI',
            ],
            'Laikipia West' => [
                'AINAPMOI',
                'BONDENI',
                'CHERETA',
                'DAM MBILI',
                'DONYORIWO',
                'Egwen Primary',
                'G.G. KINAMBA PRIMARY SCHOOL',
                'GATAMI',
                'GATHANJI',
                'GATITU',
                'GITHIMA',
                'Huho-ini Secondary',
                'ISLAND',
                'KABAGE',
                'KABATI',
                'KAGAA',
                'KAHARATI',
                'KAHUHO PRIMARY',
                'KANDUTURA',
                'KANGUMO',
                'KANJUL PRIMARY',
                'KAPKURES',
                'KARABA',
                'KIAHITI',
                'KIAMARIGA',
                'KIO',
                'KIRITI',
                'KISIRIRI',
                'KITE',
                'LAIKIPIA RANCHING',
                'LARIAK',
                'LEREMATESHO',
                'LIMUNGA',
                'LUONIEK',
                'MACHUNGURU',
                'MAGADI',
                'MAGOMANO',
                'MAHIGA',
                'MAIRO',
                'MAJANI',
                'MANYATTA',
                'MARURA NAROK',
                'MATEGITHI',
                'MATHANJI',
                'MATHIRA',
                'MATIGARI',
                'MBOMBO',
                'MELWA',
                'MELWA SPECIAL PRIMARY',
                'MERIGWIT',
                'MIHARATI',
                'MINJORE',
                'MIRANGO',
                'MITHURI',
                'MUGUONGO',
                'MUNYU',
                'MURICHU',
                'MURUAI',
                'MUTAMAIYU',
                'MUTARA',
                'MUTARAKWA',
                'MWIRERI',
                'NAGUM',
                'NAIBOROM',
                'Nakwang Primary',
                'NAROK',
                'NASERIAN',
                'NDUNYU',
                'NDURUMO',
                'NGAREMARE',
                'NGARENARO',
                'NGIRORITI PRIMARY',
                'NKILOIS',
                'NORTH TETU',
                'OLARINYIRO PRIMARY',
                'OLMAISOR',
                'OLMORAN',
                'OTHAYA M.C',
                'RUMURUTI DEB',
                'Rumuti Special school',
                'SIMOTWO',
                'SIPILI PRIMARY',
                'SIPILI SCHOOL FOR THE DEAF',
                'ST PAUL NDAGARA',
                'St Timothy Academy',
                'Starehe Day Secondary',
                'SURVEY PRIMARY',
                'WANGWACHI PRIMARY',
            ],
            'Nyahururu' => [
                'BETHEL D E B PRIMARY SCHOOL',
                'GATERO PRIMARY SCHOOL',
                'GATIRIMA PRIMARY SCHOOL',
                'GITUAMBA PRIMARY SCHOOL',
                'HUHOINI PRIMARY SCHOOL',
                'IGWAMITI',
                'KAICHAKUN PRIMARY SCHOOL',
                'KARANDI',
                'KARANGI',
                'KARIA INI',
                'KIAMBOGO',
                'KIANJOGU',
                'KIGUMO',
                'KIHEO DEB PRIMARY SCHOOL',
                'KINAMBA SPECIAL',
                'KINGUKA',
                'KIRIKO',
                'KIRIMA',
                'KISIMA',
                'KIWANJA',
                'KUNDARILLA',
                'KWANJIKU',
                'KWANJIKU SPECIAL SCH.',
                'LAIKIPIA CAMPUS',
                'LEMBUS',
                'LOBERE',
                'LOSOGWA',
                'MAHUA',
                'MAINA',
                'MAKUTANO',
                'MANGUO',
                'MARIAKANI',
                'MARURA',
                'MAYU',
                'MBOGOINI PRIMARY SCHOOL',
                'MILIMANI',
                'MOUNT ANGELS',
                'MUNG’ETHO PRIMARY',
                'MURUKU PRIMARY SCHOOL',
                'MUTETA',
                'MUTHENGERA',
                'MUTHENGERA SPECIAL',
                'MUTHIGA',
                'MWENJE',
                'NAIGERA Primary school',
                'NDARAGWITI',
                'NDINDIKA',
                'NGANO INI',
                'NGARACHI',
                'NGARENARO PRIMARY',
                'NGARENARO SPECIAL SCHOOL',
                'NGELESHA',
                'NGUU',
                'NINETY ONE MUNICIPALITY',
                'NJORUA',
                'NYAHURURU DEB',
                'NYAKIAMBI',
                'NYAKINYUA',
                'OL ARABEL',
                'OL JABETTI',
                'OL NGARUA',
                'OL NGARUA SPECIAL UNIT',
                'RONDA',
                'RUGONGO',
                'RWATHIA',
                'SALAMA',
                'SHAMANEI',
                'SIRON',
                'ST LOUIS',
                'STAREHE',
                'TANDARE',
                'THAMA PRIMARY',
                'THIGIO',
                'THIRU',
                'UASO NAROK',
            ],
        ];
    }
}
