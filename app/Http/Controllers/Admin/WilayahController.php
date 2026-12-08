<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\WilayahRequest;
use App\Models\User;
use App\Models\Wilayah;
use App\Services\ShapefileImporterService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class WilayahController extends Controller
{
    public function index(): View
    {
        $wilayah = Wilayah::with('parent')->orderBy('tipe')->orderBy('nama')->get();

        return view('admin.wilayah.index', compact('wilayah'));
    }

    public function create(): View
    {
        return view('admin.wilayah.create', [
            'parents' => Wilayah::whereIn('tipe', ['desa', 'dusun', 'rw'])->orderBy('nama')->get(),
            'existingWilayah' => $this->mapContextWilayah(),
            'mapConfig' => $this->defaultMapConfig(),
            'leaderUsers' => $this->leaderUsers(),
        ]);
    }

    public function store(WilayahRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if (isset($data['geojson']) && is_string($data['geojson'])) {
            $data['geojson'] = Wilayah::extractValidPolygonGeometry($data['geojson']);
        }

        $data['dusun_id'] = Wilayah::resolveDusunId(
            isset($data['parent_id']) && filled($data['parent_id']) ? (int) $data['parent_id'] : null,
            (string) $data['tipe']
        );

        Wilayah::create($data);

        return redirect()->route('admin.wilayah.index')
            ->with('success', 'Wilayah ditambahkan.');
    }

    public function edit(Wilayah $wilayah): View
    {
        return view('admin.wilayah.edit', [
            'wilayah' => $wilayah,
            'parents' => Wilayah::where('id', '!=', $wilayah->id)->orderBy('nama')->get(),
            'existingWilayah' => $this->mapContextWilayah($wilayah->id),
            'mapConfig' => $this->defaultMapConfig(),
            'leaderUsers' => $this->leaderUsers(),
        ]);
    }

    public function update(WilayahRequest $request, Wilayah $wilayah): RedirectResponse
    {
        $data = $request->validated();

        if (isset($data['geojson']) && is_string($data['geojson'])) {
            $data['geojson'] = Wilayah::extractValidPolygonGeometry($data['geojson']);
        }

        $data['dusun_id'] = Wilayah::resolveDusunId(
            isset($data['parent_id']) && filled($data['parent_id']) ? (int) $data['parent_id'] : null,
            (string) $data['tipe']
        );

        $wilayah->update($data);

        return redirect()->route('admin.wilayah.index')
            ->with('success', 'Wilayah diperbarui.');
    }

    /**
     * Ekspor geometri GeoJSON standar RFC 7946 untuk satu wilayah (Desa/Dusun/RW/RT).
     */
    public function exportGeojson(Wilayah $wilayah): Response
    {
        abort_if(empty($wilayah->geojson), 404, 'Wilayah ini belum memiliki geometri GeoJSON.');

        $feature = [
            'type' => 'Feature',
            'properties' => [
                'id' => $wilayah->id,
                'nama' => $wilayah->nama,
                'tipe' => $wilayah->tipe,
                'kode' => $wilayah->kode,
                'nama_ketua' => $wilayah->nama_ketua,
                'luas_ha' => $wilayah->luas_ha,
            ],
            'geometry' => $wilayah->geojson,
        ];

        $filename = 'wilayah-'.Str::slug($wilayah->kode ?: $wilayah->nama).'.geojson';

        return response(
            (string) json_encode($feature, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            200,
            [
                'Content-Type' => 'application/geo+json',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ]
        );
    }

    public function destroy(Wilayah $wilayah): RedirectResponse
    {
        if ($wilayah->hasBlockingRelations()) {
            return back()->with('error', 'Wilayah tidak dapat dihapus karena masih memiliki sub-wilayah atau data terkait.');
        }

        try {
            $wilayah->delete();

            return back()->with('success', 'Wilayah berhasil dihapus.');
        } catch (Throwable) {
            return back()->with('error', 'Wilayah tidak dapat dihapus karena masih memiliki data terkait.');
        }
    }

    /**
     * Menghasilkan template interaktif Batas Administrasi RT & RW resmi sesuai koordinat pusat peta/GPS.
     */
    public function templateResmi(Request $request, ShapefileImporterService $importer): JsonResponse
    {
        $defaults = $this->defaultMapConfig();
        $lat = $request->filled('lat') ? (float) $request->query('lat') : $defaults['lat'];
        $lng = $request->filled('lng') ? (float) $request->query('lng') : $defaults['lng'];

        if ($lat < -90 || $lat > 90) {
            $lat = $defaults['lat'];
        }
        if ($lng < -180 || $lng > 180) {
            $lng = $defaults['lng'];
        }

        $namaDesa = (string) pengaturan('nama_desa', 'Desa Sigap');

        return response()->json($importer->officialRtRwTemplate($lat, $lng, $namaDesa));
    }

    /**
     * Parsing file Shapefile (.zip / .shp + .dbf + .prj) atau GeoJSON menjadi GeoJSON FeatureCollection untuk dipilih di peta.
     */
    public function parseShapefile(Request $request, ShapefileImporterService $importer): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:15360'],
            'dbf_file' => ['nullable', 'file', 'max:10240'],
            'prj_file' => ['nullable', 'file', 'max:1024'],
        ], [
            'file.required' => 'Pilih berkas Shapefile (.zip/.shp) atau GeoJSON terlebih dahulu.',
            'file.max' => 'Ukuran maksimal berkas adalah 15 MB.',
        ]);

        try {
            $collection = $importer->parseUpload(
                $request->file('file'),
                $request->file('dbf_file'),
                $request->file('prj_file')
            );

            return response()->json($collection);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        } catch (Throwable) {
            return response()->json([
                'message' => 'Gagal memproses berkas Shapefile. Pastikan arsip berisi berkas .shp yang valid.',
            ], 422);
        }
    }

    /**
     * @return list<array{id: int, nama: string, tipe: string, kode: string|null, geojson: array<string, mixed>}>
     */
    private function mapContextWilayah(?int $excludeId = null): array
    {
        return Wilayah::query()
            ->when($excludeId !== null, fn ($q) => $q->where('id', '!=', $excludeId))
            ->whereNotNull('geojson')
            ->orderBy('tipe')
            ->orderBy('nama')
            ->get(['id', 'nama', 'tipe', 'kode', 'geojson'])
            ->map(static fn (Wilayah $w): array => [
                'id' => $w->id,
                'nama' => $w->nama,
                'tipe' => $w->tipe,
                'kode' => $w->kode,
                'geojson' => $w->geojson,
            ])
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, User>
     */
    private function leaderUsers()
    {
        return User::whereHas('roles', static function ($query): void {
            $query->whereIn('name', [
                RoleName::KEPALA_DESA->value,
                RoleName::KEPALA_DUSUN->value,
                RoleName::KETUA_RW->value,
                RoleName::KETUA_RT->value,
            ]);
        })->orderBy('name')->get(['id', 'name']);
    }

    /**
     * @return array{lat: float, lng: float, zoom: int}
     */
    private function defaultMapConfig(): array
    {
        return [
            'lat' => (float) pengaturan('koordinat_lat', -7.150975),
            'lng' => (float) pengaturan('koordinat_lng', 110.140259),
            'zoom' => (int) pengaturan('zoom_default', 15),
        ];
    }
}
