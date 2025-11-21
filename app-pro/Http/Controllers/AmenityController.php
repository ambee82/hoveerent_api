<?php

namespace App\Http\Controllers;

use App\Models\WhoweAmenity;
use Illuminate\Http\Request;

class AmenityController extends Controller
{
    public function getAmenities()
    {
        try {
            // Retrieve all amenities
              $amenities = WhoweAmenity::where('is_active', 1)->get();

            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Amenities retrieved successfully.',
                'amenities' => $amenities
            ]);
        } catch (\Exception $e) {
            // Handle any exceptions
            return response()->json([
                'status' => 'error',
                'statuscode' => 400,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
