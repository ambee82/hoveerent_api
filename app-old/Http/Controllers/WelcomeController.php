<?php

namespace App\Http\Controllers;

use App\Models\WelcomeSplash;
use Illuminate\Http\Request;

class WelcomeController extends Controller
{
    public function getWelcomeSplash()
{
    // Fetch data from the database
    $welcomeSplash = WelcomeSplash::first();

    if (!$welcomeSplash) {
        return response()->json([
            'status' => 'Failed',
            'message' => 'Welcome splash data not found'
        ], 404);
    }

    // Prepare the data array
    $data = [];

    // Add each image, text, and video as separate objects
    for ($i = 1; $i <= 3; $i++) {
        $data[] = [
            'image' => $welcomeSplash->{'splash' . $i},
            'text' => $welcomeSplash->{'message' . $i},
            'video' => $welcomeSplash->video,
        ];
    }

    // Return JSON response with data
    return response()->json([
        'status' => 'Success',
        'statusCode' => 200,
        'data' => $data,
    ]);
}

}
