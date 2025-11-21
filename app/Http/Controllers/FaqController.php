<?php


namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Faq;
use App\Models\WhoweFaqCategory;
use Illuminate\Support\Facades\DB;

class FaqController extends Controller
{

// public function faq()
// {
//     // Fetch only active categories with their related active FAQs
//     $categories = WhoweFaqCategory::with(['faq' => function ($query) {
//         $query->where('is_active', true);
//     }])->where('is_active', true)->get();

//     // Pass the categories to the view
//     return view('faq', compact('categories'));
// }

public function search(Request $request)
{
    $query = $request->input('query');

    // Search for matching questions and answers in the database
    $results = DB::table('whowe_faq')->where('question', 'like', '%' . $query . '%')
        ->orWhere('answer', 'like', '%' . $query . '%')
        ->get();

    return response()->json([
        'data' => $results
    ]);
}


public function faq(Request $request)
{
    $searchQuery = $request->input('question', '');

    // Base query for categories with their FAQs - use the correct relationship name
    $categoriesQuery = WhoweFaqCategory::with(['faqs' => function ($query) use ($searchQuery) {
        $query->where('is_active', true);
        if (!empty($searchQuery)) {
            $query->where('question', 'like', '%' . $searchQuery . '%');
        }
    }])->where('is_active', true);

    $categories = $categoriesQuery->get();
    $filteredCategories = $categoriesQuery->get(); // For active category determination

    // Determine the active category
    $activeCategoryId = null;
    foreach ($filteredCategories as $category) {
        if ($category->faqs->isNotEmpty()) {
            $activeCategoryId = $category->id;
            break;
        }
    }

    // Fallback to first category if none found
    if (!$activeCategoryId && $categories->isNotEmpty()) {
        $activeCategoryId = $categories->first()->id;
    }

    // Remove HTML tags from answers
    $categories->each(function ($category) {
        $category->faqs->each(function ($faq) {
            $faq->answer = strip_tags($faq->answer);
        });
    });

    return response()->json([
        'categories' => $categories,
        'searchQuery' => $searchQuery,
        'activeCategoryId' => $activeCategoryId
    ]);
}

    
}
