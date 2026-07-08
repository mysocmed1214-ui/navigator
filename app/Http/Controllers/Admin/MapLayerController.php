<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MapLayer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

class MapLayerController extends Controller
{
    public function index()
    {
        return response()->json(MapLayer::orderBy('created_at', 'desc')->get());
    }

    public function getActiveLayers()
    {
        return response()->json(MapLayer::where('is_active', true)->get());
    }

    public function upload(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'file' => 'required|file|max:10240', // 10MB
        ]);

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        $originalName = $file->getClientOriginalName();
        $fileName = time() . '_' . Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) . '.' . $extension;
        
        $path = $file->storeAs('map_layers', $fileName, 'public');
        $fullPath = storage_path('app/public/' . $path);

        $geojsonData = null;
        $fileType = $extension;

        try {
            if ($extension === 'geojson' || $extension === 'json') {
                $geojsonData = file_get_contents($fullPath);
                // Validate if it's valid JSON
                if (!json_decode($geojsonData)) {
                    throw new \Exception('Invalid GeoJSON file.');
                }
            } elseif ($extension === 'kml') {
                $geojsonData = $this->convertKmlToGeoJson($fullPath);
            } elseif ($extension === 'csv') {
                $geojsonData = $this->convertCsvToGeoJson($fullPath);
            } elseif ($extension === 'zip') {
                $geojsonData = $this->convertShapefileToGeoJson($fullPath);
            } else {
                throw new \Exception('Unsupported file type.');
            }

            if (!$geojsonData) {
                throw new \Exception('Failed to process file.');
            }

            $mapLayer = MapLayer::create([
                'name' => $request->name,
                'file_name' => $fileName,
                'file_type' => $fileType,
                'geojson_data' => $geojsonData,
                'is_active' => true,
            ]);

            return response()->json([
                'message' => 'Layer uploaded successfully.',
                'layer' => $mapLayer
            ]);

        } catch (\Exception $e) {
            Storage::disk('public')->delete($path);
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function destroy($id)
    {
        $layer = MapLayer::findOrFail($id);
        Storage::disk('public')->delete('map_layers/' . $layer->file_name);
        $layer->delete();

        return response()->json(['message' => 'Layer deleted successfully.']);
    }

    public function toggle($id)
    {
        $layer = MapLayer::findOrFail($id);
        $layer->update(['is_active' => !$layer->is_active]);

        return response()->json([
            'message' => 'Layer status updated.',
            'is_active' => $layer->is_active
        ]);
    }

    private function convertKmlToGeoJson($path)
    {
        $xml = file_get_contents($path);
        $kml = simplexml_load_string($xml);
        $features = [];

        // Support for Placemarks with various geometries, ignoring namespaces
        foreach ($kml->xpath('//*[local-name()="Placemark"]') as $placemark) {
            $properties = [
                'name' => (string)$placemark->name,
                'description' => (string)$placemark->description,
            ];

            $geometry = null;

            // Point
            $point = $placemark->xpath('.//*[local-name()="Point"]');
            if (!empty($point)) {
                $coords = explode(',', trim((string)$point[0]->coordinates));
                if (count($coords) >= 2) {
                    $geometry = [
                        'type' => 'Point',
                        'coordinates' => [(float)$coords[0], (float)$coords[1]]
                    ];
                }
            }
            
            // LineString
            if (!$geometry) {
                $lineString = $placemark->xpath('.//*[local-name()="LineString"]');
                if (!empty($lineString)) {
                    $coordStrings = explode(' ', trim((string)$lineString[0]->coordinates));
                    $coordinates = [];
                    foreach ($coordStrings as $str) {
                        $str = trim($str);
                        if (empty($str)) continue;
                        $c = explode(',', $str);
                        if (count($c) >= 2) {
                            $coordinates[] = [(float)$c[0], (float)$c[1]];
                        }
                    }
                    if (count($coordinates) >= 2) {
                        $geometry = [
                            'type' => 'LineString',
                            'coordinates' => $coordinates
                        ];
                    }
                }
            }

            // Polygon
            if (!$geometry) {
                $polygon = $placemark->xpath('.//*[local-name()="Polygon"]');
                if (!empty($polygon)) {
                    $coordStrings = explode(' ', trim((string)$polygon[0]->outerBoundaryIs->LinearRing->coordinates));
                    $coordinates = [];
                    foreach ($coordStrings as $str) {
                        $str = trim($str);
                        if (empty($str)) continue;
                        $c = explode(',', $str);
                        if (count($c) >= 2) {
                            $coordinates[] = [(float)$c[0], (float)$c[1]];
                        }
                    }
                    if (count($coordinates) >= 3) {
                        $geometry = [
                            'type' => 'Polygon',
                            'coordinates' => [$coordinates]
                        ];
                    }
                }
            }

            if ($geometry) {
                $features[] = [
                    'type' => 'Feature',
                    'geometry' => $geometry,
                    'properties' => $properties
                ];
            }
        }

        return json_encode([
            'type' => 'FeatureCollection',
            'features' => $features
        ]);
    }

    private function convertCsvToGeoJson($path)
    {
        $handle = fopen($path, 'r');
        $header = fgetcsv($handle);
        $features = [];

        $latCol = -1;
        $lngCol = -1;

        foreach ($header as $i => $col) {
            $col = strtolower(trim($col));
            if (in_array($col, ['lat', 'latitude'])) $latCol = $i;
            if (in_array($col, ['lng', 'longitude', 'lon'])) $lngCol = $i;
        }

        if ($latCol === -1 || $lngCol === -1) {
            throw new \Exception('CSV must contain latitude and longitude columns.');
        }

        while (($row = fgetcsv($handle)) !== false) {
            if (!isset($row[$latCol]) || !isset($row[$lngCol])) continue;

            $properties = [];
            foreach ($header as $i => $col) {
                $properties[$col] = $row[$i];
            }

            $features[] = [
                'type' => 'Feature',
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [(float)$row[$lngCol], (float)$row[$latCol]]
                ],
                'properties' => $properties
            ];
        }

        fclose($handle);

        return json_encode([
            'type' => 'FeatureCollection',
            'features' => $features
        ]);
    }

    private function convertShapefileToGeoJson($zipPath)
    {
        $tempDir = storage_path('app/temp_shapefile_' . time());
        mkdir($tempDir);

        try {
            $zip = new \ZipArchive;
            if ($zip->open($zipPath) === TRUE) {
                $zip->extractTo($tempDir);
                $zip->close();
            } else {
                throw new \Exception('Failed to open ZIP file.');
            }

            // Find the .shp file
            $shpFile = null;
            foreach (scandir($tempDir) as $file) {
                if (strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'shp') {
                    $shpFile = $tempDir . '/' . $file;
                    break;
                }
            }

            if (!$shpFile) {
                throw new \Exception('No .shp file found in ZIP.');
            }

            $outputFile = $tempDir . '/output.json';
            
            // Execute ogr2ogr
            // -t_srs crs:84 ensures output is in WGS84 (lat/lng)
            $result = Process::run(['ogr2ogr', '-f', 'GeoJSON', '-t_srs', 'crs:84', $outputFile, $shpFile]);

            if (!$result->successful()) {
                throw new \Exception('ogr2ogr conversion failed: ' . $result->errorOutput());
            }

            $geojsonData = file_get_contents($outputFile);
            return $geojsonData;

        } finally {
            // Cleanup temp directory
            $this->deleteDirectory($tempDir);
        }
    }

    private function deleteDirectory($dir) {
        if (!file_exists($dir)) return true;
        if (!is_dir($dir)) return unlink($dir);
        foreach (scandir($dir) as $item) {
            if ($item == '.' || $item == '..') continue;
            if (!$this->deleteDirectory($dir . DIRECTORY_PATH_SEPARATOR . $item)) return false;
        }
        return rmdir($dir);
    }
}
