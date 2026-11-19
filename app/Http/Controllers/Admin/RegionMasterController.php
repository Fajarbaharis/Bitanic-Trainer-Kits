<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\Province;
use App\Models\Regency;
use App\Models\RegionDatasetMetadata;
use App\Services\Geo\SchoolDistributionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class RegionMasterController extends Controller
{
    public function __construct(
        protected SchoolDistributionService $distributionService
    ) {}

    /**
     * Display either the School Distribution Dashboard (default) or the administrative reference dataset.
     */
    public function index(Request $request): View
    {
        $metadata = RegionDatasetMetadata::where('status', 'active')->latest()->first();

        // If explicitly requested administrative reference view or level filter
        if ($request->query('view') === 'reference' || $request->has('level')) {
            $level = $request->query('level', 'provinces');
            $search = trim((string) $request->query('search', ''));
            $selectedProvince = $request->query('province_code');
            $selectedRegency = $request->query('regency_code');
            $provinces = Province::orderBy('name')->get();

            if ($level === 'regencies') {
                $query = Regency::with('province');

                if (! empty($selectedProvince)) {
                    $query->where('province_code', $selectedProvince);
                }

                if (! empty($search)) {
                    $tokens = array_filter(preg_split('/\s+/', trim($search)));
                    foreach ($tokens as $token) {
                        $like = '%'.mb_strtolower($token, 'UTF-8').'%';
                        $query->where(function ($q) use ($like) {
                            $q->whereRaw('LOWER(name) LIKE ?', [$like])
                                ->orWhereRaw('LOWER(code) LIKE ?', [$like]);
                        });
                    }
                }

                $items = $query->orderBy('name')->paginate(20)->withQueryString();
            } elseif ($level === 'districts') {
                $query = District::with('regency.province');

                if (! empty($selectedRegency)) {
                    $query->where('regency_code', $selectedRegency);
                } elseif (! empty($selectedProvince)) {
                    $query->whereHas('regency', function ($q) use ($selectedProvince) {
                        $q->where('province_code', $selectedProvince);
                    });
                }

                if (! empty($search)) {
                    $tokens = array_filter(preg_split('/\s+/', trim($search)));
                    foreach ($tokens as $token) {
                        $like = '%'.mb_strtolower($token, 'UTF-8').'%';
                        $query->where(function ($q) use ($like) {
                            $q->whereRaw('LOWER(name) LIKE ?', [$like])
                                ->orWhereRaw('LOWER(code) LIKE ?', [$like]);
                        });
                    }
                }

                $items = $query->orderBy('name')->paginate(20)->withQueryString();
            } else {
                $level = 'provinces';
                $query = Province::withCount(['regencies', 'schools']);

                if (! empty($search)) {
                    $tokens = array_filter(preg_split('/\s+/', trim($search)));
                    foreach ($tokens as $token) {
                        $like = '%'.mb_strtolower($token, 'UTF-8').'%';
                        $query->where(function ($q) use ($like) {
                            $q->whereRaw('LOWER(name) LIKE ?', [$like])
                                ->orWhereRaw('LOWER(code) LIKE ?', [$like]);
                        });
                    }
                }

                $items = $query->orderBy('name')->paginate(20)->withQueryString();
            }

            return view('pages.master.regions.reference', compact(
                'items',
                'level',
                'search',
                'selectedProvince',
                'selectedRegency',
                'provinces',
                'metadata'
            ));
        }

        // Primary: Persebaran Sekolah Mitra BITANIC Dashboard
        $statusFilter = (string) $request->query('status', 'all');
        $search = $request->query('search');
        $selectedProvince = $request->query('province_code') ?? $request->query('province');
        $selectedRegency = $request->query('regency_code') ?? $request->query('regency');
        $selectedDistrict = $request->query('district_code') ?? $request->query('district');
        $showArchived = $request->boolean('show_archived', false);

        $distribution = $this->distributionService->getDistributionData(
            statusFilter: $statusFilter,
            search: $search,
            selectedProvinceCode: $selectedProvince,
            selectedRegencyCode: $selectedRegency,
            selectedDistrictCode: $selectedDistrict,
            includeArchived: $showArchived
        );

        return view('pages.master.regions.index', compact('distribution', 'metadata'));
    }

    /**
     * Trigger synchronization of Indonesian administrative region reference data.
     */
    public function sync(Request $request): RedirectResponse
    {
        $exitCode = Artisan::call('bitanic:sync-indonesian-regions', [
            '--force' => true,
        ]);

        if ($exitCode === 0) {
            return redirect()->route('master.regions.index')
                ->with('success', 'Data referensi Wilayah Indonesia berhasil disinkronisasi.');
        }

        return redirect()->route('master.regions.index')
            ->with('error', 'Gagal menyinkronisasi data referensi Wilayah Indonesia.');
    }

    /**
     * Cascading API: Get all provinces.
     */
    public function provinces(Request $request): JsonResponse
    {
        $provinces = Province::select('code', 'name')->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data' => $provinces,
        ]);
    }

    /**
     * Cascading API: Get regencies by province code.
     */
    public function regencies(Request $request): JsonResponse
    {
        $provinceCode = $request->query('province_code');

        if (empty($provinceCode)) {
            return response()->json([
                'success' => false,
                'message' => 'Parameter province_code is required.',
                'data' => [],
            ], 422);
        }

        $regencies = Regency::where('province_code', $provinceCode)
            ->select('code', 'name', 'province_code')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $regencies,
        ]);
    }

    /**
     * Cascading API: Get districts by regency code.
     */
    public function districts(Request $request): JsonResponse
    {
        $regencyCode = $request->query('regency_code');

        if (empty($regencyCode)) {
            return response()->json([
                'success' => false,
                'message' => 'Parameter regency_code is required.',
                'data' => [],
            ], 422);
        }

        $districts = District::where('regency_code', $regencyCode)
            ->select('code', 'name', 'regency_code')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $districts,
        ]);
    }

    /**
     * Smart Location Search API (Top 3 Recommendations)
     * Provides fast, debounced location suggestions tailored for Indonesian institutions.
     */
    public function searchLocations(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));

        if (mb_strlen($query, 'UTF-8') < 2) {
            return response()->json([
                'success' => true,
                'data' => [],
            ]);
        }

        $cacheKey = 'location_search_'.md5(mb_strtolower($query, 'UTF-8'));

        $results = Cache::remember($cacheKey, 1800, function () use ($query) {
            try {
                $response = Http::withoutVerifying()->withHeaders([
                    'User-Agent' => 'Bitanic-Precision-Agriculture/1.0 (smk@bitanic.id)',
                    'Accept-Language' => 'id,en',
                ])->timeout(5)->get('https://nominatim.openstreetmap.org/search', [
                    'format' => 'jsonv2',
                    'q' => $query,
                    'countrycodes' => 'id',
                    'limit' => 3,
                    'addressdetails' => 1,
                ]);

                if ($response->successful()) {
                    $items = $response->json();
                    if (is_array($items) && ! empty($items)) {
                        return array_map(function ($item) {
                            $addr = $item['address'] ?? [];
                            $type = $item['type'] ?? 'place';
                            $class = $item['category'] ?? ($item['class'] ?? '');

                            // Categorize item
                            $category = 'general';
                            $categoryLabel = 'Lokasi / Landmark';
                            if ($class === 'amenity' && in_array($type, ['school', 'college', 'university', 'kindergarten'])) {
                                $category = 'school';
                                $categoryLabel = 'Sekolah / Vokasi';
                            } elseif (in_array($type, ['administrative', 'city', 'town', 'village', 'subdistrict', 'district', 'county', 'state'])) {
                                $category = 'administrative';
                                $categoryLabel = 'Wilayah Administratif';
                            } elseif ($class === 'highway' || in_array($type, ['residential', 'road', 'street', 'living_street'])) {
                                $category = 'street';
                                $categoryLabel = 'Jalan / Alamat';
                            }

                            // Extract title name
                            $name = $item['name'] ?? '';
                            if (empty($name)) {
                                $parts = explode(',', $item['display_name'] ?? '');
                                $name = trim($parts[0] ?? '');
                            }

                            // Hierarchy (kabupaten, provinsi)
                            $hierarchyParts = [];
                            if (! empty($addr['town']) || ! empty($addr['district']) || ! empty($addr['suburb'])) {
                                $hierarchyParts[] = 'Kec. '.($addr['town'] ?? ($addr['district'] ?? $addr['suburb']));
                            }
                            if (! empty($addr['city']) || ! empty($addr['county'])) {
                                $hierarchyParts[] = $addr['city'] ?? $addr['county'];
                            }
                            if (! empty($addr['state'])) {
                                $hierarchyParts[] = $addr['state'];
                            }
                            $hierarchy = ! empty($hierarchyParts) ? implode(', ', $hierarchyParts) : ($item['display_name'] ?? '');

                            return [
                                'place_id' => $item['place_id'] ?? null,
                                'name' => $name,
                                'display_name' => $item['display_name'] ?? '',
                                'hierarchy' => $hierarchy,
                                'category' => $category,
                                'category_label' => $categoryLabel,
                                'lat' => (float) $item['lat'],
                                'lng' => (float) $item['lon'],
                            ];
                        }, array_slice($items, 0, 3));
                    }
                }
            } catch (\Throwable $e) {
                // If OSM fails or network error, fallback to local Kemendagri DB
            }

            // Fallback: Local Kemendagri Search (up to 3 items)
            $tokens = array_filter(preg_split('/\s+/', $query));
            $localResults = [];

            // 1. Check districts
            $districtQuery = District::with(['regency.province']);
            foreach ($tokens as $token) {
                $districtQuery->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($token, 'UTF-8').'%']);
            }
            $districts = $districtQuery->limit(3)->get();
            foreach ($districts as $d) {
                $localResults[] = [
                    'place_id' => 'dist_'.$d->code,
                    'name' => 'Kecamatan '.$d->name,
                    'display_name' => 'Kec. '.$d->name.', '.$d->regency?->name.', '.$d->regency?->province?->name,
                    'hierarchy' => ($d->regency?->name ?? '').', '.($d->regency?->province?->name ?? ''),
                    'category' => 'administrative',
                    'category_label' => 'Kecamatan (Kemendagri)',
                    'lat' => -6.9175,
                    'lng' => 107.6191,
                ];
            }

            // If not full, check regencies
            if (count($localResults) < 3) {
                $regencyQuery = Regency::with('province');
                foreach ($tokens as $token) {
                    $regencyQuery->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($token, 'UTF-8').'%']);
                }
                $regencies = $regencyQuery->limit(3 - count($localResults))->get();
                foreach ($regencies as $r) {
                    $localResults[] = [
                        'place_id' => 'reg_'.$r->code,
                        'name' => $r->name,
                        'display_name' => $r->name.', '.$r->province?->name,
                        'hierarchy' => $r->province?->name ?? 'Indonesia',
                        'category' => 'administrative',
                        'category_label' => 'Kabupaten / Kota (Kemendagri)',
                        'lat' => -6.9175,
                        'lng' => 107.6191,
                    ];
                }
            }

            return array_slice($localResults, 0, 3);
        });

        return response()->json([
            'success' => true,
            'data' => $results,
        ]);
    }

    /**
     * GIS Reverse Geocoding API:
     * Resolves latitude and longitude coordinates into official Kemendagri / BPS administrative regions
     * (Province, Regency, District) and human-friendly address.
     */
    public function reverseGeocode(Request $request): JsonResponse
    {
        $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $lat = (float) $request->query('lat');
        $lng = (float) $request->query('lng');

        try {
            $response = Http::withoutVerifying()->withHeaders([
                'User-Agent' => 'Bitanic-Precision-Agriculture/1.0 (smk@bitanic.id)',
                'Accept-Language' => 'id,en',
            ])->timeout(6)->get('https://nominatim.openstreetmap.org/reverse', [
                'format' => 'jsonv2',
                'lat' => $lat,
                'lon' => $lng,
                'addressdetails' => 1,
            ]);

            if (! $response->successful()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Layanan geocoding OSM tidak merespons.',
                    'data' => null,
                ], 502);
            }

            $json = $response->json();
            $addr = $json['address'] ?? [];
            $displayName = $json['display_name'] ?? '';

            $state = $addr['state'] ?? '';
            $regencyCandidates = array_filter([
                $addr['county'] ?? null,
                $addr['city'] ?? null,
                $addr['city_district'] ?? null,
            ]);
            $districtCandidates = array_filter([
                $addr['subdistrict'] ?? null,
                $addr['city_district'] ?? null,
                $addr['district'] ?? null,
                $addr['town'] ?? null,
                $addr['municipality'] ?? null,
                $addr['suburb'] ?? null,
                $addr['neighbourhood'] ?? null,
                $addr['village'] ?? null,
            ]);

            // 1. Match Province
            $cleanState = strtolower(preg_replace('/^(provinsi|daerah khusus ibukota|daerah istimewa)\s+/i', '', trim($state)));
            $province = ! empty($cleanState)
                ? Province::whereRaw('LOWER(name) LIKE ?', ["%{$cleanState}%"])->first()
                : null;

            $matchedRegency = null;
            $matchedDistrict = null;
            $regenciesList = [];
            $districtsList = [];

            if ($province) {
                // Fetch all regencies for this province so the dropdown is ready
                $regenciesList = Regency::where('province_code', $province->code)
                    ->select('code', 'name', 'province_code')
                    ->orderBy('name')
                    ->get();

                // 2. Match Regency
                foreach ($regencyCandidates as $cand) {
                    $isKota = str_contains(strtolower($cand), 'kota');
                    $isKab = str_contains(strtolower($cand), 'kabupaten') || str_contains(strtolower($cand), 'kab.');
                    $cleanCand = strtolower(preg_replace('/^(kabupaten|kota|kab\.|adm\.)\s+/i', '', trim($cand)));

                    $regencyQuery = Regency::where('province_code', $province->code)
                        ->whereRaw('LOWER(name) LIKE ?', ["%{$cleanCand}%"]);

                    if ($isKota) {
                        $matchedRegency = (clone $regencyQuery)->whereRaw("LOWER(name) LIKE 'kota %'")->first() ?? $regencyQuery->first();
                    } elseif ($isKab) {
                        $matchedRegency = (clone $regencyQuery)->whereRaw("LOWER(name) LIKE 'kabupaten %'")->first() ?? $regencyQuery->first();
                    } else {
                        $matchedRegency = $regencyQuery->first();
                    }

                    if ($matchedRegency) {
                        break;
                    }
                }

                if ($matchedRegency) {
                    // Fetch all districts for this regency so the dropdown is ready
                    $districtsList = District::where('regency_code', $matchedRegency->code)
                        ->select('code', 'name', 'regency_code')
                        ->orderBy('name')
                        ->get();

                    // 3. Match District
                    foreach ($districtCandidates as $cand) {
                        $cleanCand = strtolower(preg_replace('/^(kecamatan|kec\.|distrik)\s+/i', '', trim($cand)));
                        if (empty($cleanCand)) {
                            continue;
                        }

                        $matchedDistrict = District::where('regency_code', $matchedRegency->code)
                            ->where(function ($q) use ($cleanCand) {
                                $q->whereRaw('LOWER(name) = ?', [$cleanCand])
                                    ->orWhereRaw('LOWER(name) LIKE ?', ["%{$cleanCand}%"]);
                            })
                            ->first();

                        if ($matchedDistrict) {
                            break;
                        }
                    }
                }
            }

            // Build clean formatted address suggestion (Indonesian standard format)
            // Example: "Jl. Arief Rahman Hakim No. 35, Kel. Cigadung, Kec. Subang, Kab. Subang, Jawa Barat 41213"
            $addressParts = [];

            // 1. Street & House Number
            if (! empty($addr['road'])) {
                $road = trim($addr['road']);
                if (! preg_match('/^(jl\.|jalan|gg\.|gang|komplek|kompleks|blok)\b/i', $road)) {
                    $road = 'Jl. '.$road;
                }
                if (! empty($addr['house_number'])) {
                    $road .= ' No. '.trim($addr['house_number']);
                }
                $addressParts[] = $road;
            }

            // 2. Village / Urban Sub-district
            $village = $addr['village'] ?? ($addr['suburb'] ?? ($addr['neighbourhood'] ?? null));
            if (! empty($village)) {
                $cleanVillage = trim($village);
                if (! preg_match('/^(kel\.|kelurahan|desa|kampung|kp\.)\b/i', $cleanVillage)) {
                    $cleanVillage = 'Kel. '.$cleanVillage;
                }
                $addressParts[] = $cleanVillage;
            }

            // 3. District / Subdistrict (Kecamatan)
            if ($matchedDistrict) {
                $addressParts[] = 'Kec. '.ucwords(strtolower(trim($matchedDistrict->name)));
            } elseif (! empty($districtCandidates)) {
                $firstDistrict = reset($districtCandidates);
                $addressParts[] = 'Kec. '.ucwords(strtolower(preg_replace('/^(kecamatan|kec\.)\s+/i', '', trim($firstDistrict))));
            }

            // 4. Regency / City (Kabupaten / Kota)
            if ($matchedRegency) {
                $regName = trim($matchedRegency->name);
                if (stripos($regName, 'KABUPATEN ') === 0) {
                    $addressParts[] = 'Kab. '.ucwords(strtolower(substr($regName, 10)));
                } elseif (stripos($regName, 'KOTA ') === 0) {
                    $addressParts[] = 'Kota '.ucwords(strtolower(substr($regName, 5)));
                } else {
                    $addressParts[] = ucwords(strtolower($regName));
                }
            } elseif (! empty($regencyCandidates)) {
                $firstReg = reset($regencyCandidates);
                $cleanReg = ucwords(strtolower(trim($firstReg)));
                $addressParts[] = $cleanReg;
            }

            // 5. Province & Postal Code (e.g. "Jawa Barat 41213")
            $provinceName = $province ? ucwords(strtolower(trim($province->name))) : (! empty($state) ? ucwords(strtolower(trim($state))) : '');
            $postcode = ! empty($addr['postcode']) ? trim($addr['postcode']) : '';
            if (! empty($provinceName)) {
                $provWithPostal = $provinceName.(! empty($postcode) ? ' '.$postcode : '');
                $addressParts[] = $provWithPostal;
            } elseif (! empty($postcode)) {
                $addressParts[] = $postcode;
            }

            $formattedAddress = ! empty($addressParts) ? implode(', ', $addressParts) : $displayName;

            return response()->json([
                'success' => true,
                'data' => [
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'province_code' => $province?->code,
                    'province_name' => $province?->name,
                    'regency_code' => $matchedRegency?->code,
                    'regency_name' => $matchedRegency?->name,
                    'district_code' => $matchedDistrict?->code,
                    'district_name' => $matchedDistrict?->name,
                    'address' => $formattedAddress,
                    'display_name' => $displayName,
                    'regencies' => $regenciesList,
                    'districts' => $districtsList,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses geocoding: '.$e->getMessage(),
                'data' => null,
            ], 500);
        }
    }
}
