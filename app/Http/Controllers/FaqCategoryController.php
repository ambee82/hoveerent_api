<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\WhoweFaqCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class FaqCategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $faq = WhoweFaqCategory::all();
        return response()->json($faq);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Validate incoming request
        $validator = Validator::make($request->all(), [
            'name'=> 'required',
            'is_active' => 'required|boolean',
        ]);
    
        // If validation fails, return error response
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 400);
        }
    
        // Create a new instance of WhoweStepsOwner model and fill it with request data
        $faq = new WhoweFaqCategory();
        $faq->name = $request->input('name');
        $faq->is_active = $request->input('is_active');
    
        // Save the new owner steps
        $faq->save();
    
        // Return success response
        return response()->json(['message' => 'Faq created successfully'], 201);
    }



    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        try {
            // Find the subscription by its ID
            $faq = WhoweFaqCategory::findOrFail($id);

            // Return the response with the subscription data
            return response()->json(['data' => $faq], 200);
        } catch (\Exception $e) {
            // Handle the case when the subscription is not found
            return response()->json(['error' => 'faq not found.'], 404);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            $request->validate([
                'name'=> 'required',
                'is_active' => 'required|boolean',
            ]);
    
            $name = $request->input('name');
            $is_active = $request->input('is_active');
    
            // Using the Eloquent model for update instead of DB facade
            $faq = WhoweFaqCategory::findOrFail($id);
            $faq->name = $name;
            $faq->is_active = $is_active;
            $faq->save();
    
            return response()->json(['message' => 'faq updated successfully'], 200);
        } catch (\Exception $e) {
            // Log the error for debugging
            // \Log::error('Error updating ownersteps: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to update faq'], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */


    public function destroy(string $id)
    {  // Using DB facade to execute the delete query
        DB::table('whowe_faq_categories')->where('id', $id)->delete();

        return response(['message' => 'faq deleted successfully'], 200);
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
    
            'is_active' => 'required|boolean',
        ]);
        $is_active = $request->input('is_active');
    
        // Using DB facade to execute the update query
        $updated = DB::table('whowe_faq_categories')
                      ->where('id', $id)
                      ->update([
                       
                        'is_active' => $is_active
                    ]);
    
        if ($updated) {
            return response()->json(['message' => 'faq status updated successfully'], 200);
        } else {
            return response()->json(['error' => 'Failed to update status'], 500);
        }
    }
    
    
        public function getFaqCategoryCount()
    {
        try {
            // Fetch the total count of FAQ categories
            $faqCategoryCount = WhoweFaqCategory::count();

            // Return the count as JSON response
            return response()->json(['faqCategoryCount' => $faqCategoryCount], 200);
        } catch (\Exception $e) {
            // Handle the case when there's an error
            return response()->json(['error' => 'Failed to fetch FAQ category count.'], 500);
        }
    }


}
