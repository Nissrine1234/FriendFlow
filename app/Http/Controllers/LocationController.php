<?php

namespace App\Http\Controllers;

use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LocationController extends Controller
{
    /**
     * Display the main tracking interface
     */
    public function index()
    {
        return view('tracking');
    }

    /**
     * Store a new location
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'tracking_code' => 'required|string|max:255',
            'device_name' => 'nullable|string|max:255',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'accuracy' => 'nullable|numeric|min:0',
        ]);

        $location = Location::create([
            'tracking_code' => $validated['tracking_code'],
            'device_name' => $validated['device_name'] ?? 'Unknown Device',
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'accuracy' => $validated['accuracy'] ?? null,
            'tracked_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Location saved successfully',
            'data' => $location
        ], 201);
    }

    /**
     * Get latest location for a tracking code
     */
    public function show($trackingCode)
    {
        $location = Location::where('tracking_code', $trackingCode)
            ->latest('tracked_at')
            ->first();

        if (!$location) {
            return response()->json([
                'success' => false,
                'message' => 'No location found for this tracking code'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $location
        ]);
    }

    /**
     * Get location history for a tracking code
     */
    public function history($trackingCode)
    {
        $locations = Location::where('tracking_code', $trackingCode)
            ->orderBy('tracked_at', 'desc')
            ->limit(50)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $locations
        ]);
    }

    /**
     * Generate a new tracking code
     */
    public function generateCode()
    {
        $code = strtoupper(Str::random(8));
        
        // Ensure uniqueness
        while (Location::where('tracking_code', $code)->exists()) {
            $code = strtoupper(Str::random(8));
        }

        return response()->json([
            'success' => true,
            'tracking_code' => $code
        ]);
    }

    /**
     * Get all active tracking codes with their latest locations
     */
    public function active()
    {
        $locations = Location::select('tracking_code', 'device_name')
            ->selectRaw('MAX(tracked_at) as last_tracked')
            ->selectRaw('(SELECT latitude FROM locations l2 WHERE l2.tracking_code = locations.tracking_code ORDER BY tracked_at DESC LIMIT 1) as latitude')
            ->selectRaw('(SELECT longitude FROM locations l2 WHERE l2.tracking_code = locations.tracking_code ORDER BY tracked_at DESC LIMIT 1) as longitude')
            ->groupBy('tracking_code', 'device_name')
            ->having('last_tracked', '>=', now()->subHours(24))
            ->get();

        return response()->json([
            'success' => true,
            'data' => $locations
        ]);
    }
}
