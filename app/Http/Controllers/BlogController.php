<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Bloglist;
use App\Models\Propertytype;
use Illuminate\Support\Facades\DB;

class BlogController extends Controller
{
    
public function blog(Request $request)
{
    $selectedCategory = $request->query('category');
    $searchTerm = $request->input('search');
    
    // Start with active blogs only
    $query = Bloglist::where('is_active', true);

    // Filter by category if provided and not 'All Blogs'
    if ($selectedCategory && $selectedCategory !== 'All Blogs') {
        $query->whereHas('propertyType', function ($q) use ($selectedCategory) {
            $q->where('type', $selectedCategory);
        });
    }

    // Search functionality
    if ($searchTerm) {
        $query->where(function ($q) use ($searchTerm) {
            $q->where('title', 'like', '%' . $searchTerm . '%')
                ->orWhere('category', 'like', '%' . $searchTerm . '%')
                ->orWhereHas('propertyType', function ($q) use ($searchTerm) {
                    $q->where('type', 'like', '%' . $searchTerm . '%');
                });
        });
    }

    // Get all results with eager loading for relationships
    if($searchTerm){
  $blogs = $query->with('propertyType')
                   ->where('category' ,$searchTerm)
                   ->orderBy('created_at', 'desc')
                   ->get();
    }
  else{
      $blogs = $query->with('propertyType')
                   ->orderBy('created_at', 'desc')
                   ->get();
  }

    // Transform the blog content to remove HTML tags
    $blogs->transform(function ($blog) {
        $blog->content = strip_tags($blog->content);
        return $blog;
    });

    // Get all property types
    $propertyTypes = Propertytype::all();

    // Fetch latest 3 blogs for the recent section
    $recentBlogs = Bloglist::where('is_active', true)
                          ->with('propertyType')
                          ->latest()
                          ->take(3)
                          ->get();

    // Remove HTML tags from recent blogs content
    $recentBlogs->transform(function ($blog) {
        $blog->content = strip_tags($blog->content);
        return $blog;
    });

    return response()->json([
        'blogs' => $blogs,
        'propertyTypes' => $propertyTypes,
        'selectedCategory' => $selectedCategory,
        'searchTerm' => $searchTerm,
        'recentBlogs' => $recentBlogs
    ]);
}
public function blogDetail($slug)
{
    $bloging = Bloglist::where('slug', $slug)->firstOrFail();
    $propertyTypes = Propertytype::all();

    $recentBlogs = Bloglist::where('is_active', 1)
        ->orderBy('created_at', 'desc')
        ->take(3)
        ->get();

    return response()->json([
        'bloging' => $blogs,
        'propertyTypes' => $propertyTypes,
        'recentBlogs' => $recentBlogs
    ]);

}
}