<?php

namespace App\Http\Controllers;

use App\Models\{
    WhoweAmenity,
    WhoweAvailability,
    WhoweBanner,
    WhoweBhk,
    WhoweBlog,
    WhoweCmsPage,
    WhoweFaq,
    WhoweFaqCategory,
    WhoweFurnish,
    WhoweRole,
    WhoweGovernmentProof,
    WhowePropertyAge,
    WhowePropertyType,
    WhoweSplash,
    WhoweSubscriptionPlan,
    WhoweTenantType,
    WhoweTestimonial};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class AppconfigController extends Controller
{

    public function getFaqDetailsByCategories()
{
    // Retrieve all FAQ categories
    $categories = WhoweFaqCategory::with('faqs')->get();

    // Return the categories with associated FAQs
    return $categories;
}
  public function getSubscription()
{
   $subscriptionPlan = WhoweSubscriptionPlan::where('is_active', 1)->get();
   
     return response()->json(['status' => 'success',  'statuscode' => 200,
        'message' => 'Subscription plan','data' => $subscriptionPlan]);
}
    public function getDetails()
    {

        $roles = WhoweRole::all();
        $governmentProofs = WhoweGovernmentProof::all();
        $splash = WhoweSplash::all();
        $cmsPages = WhoweCmsPage::pluck('url', 'slug')->all();
        $subscriptionPlan = WhoweSubscriptionPlan::where('is_active', 1)->get();
        
$plansWithFeatures = [];

foreach ($subscriptionPlan as $plan) {
    // Unserialize the features array
    // $features = json_decode($plan->features);
$features = $this->extractTextFromHtml($plan->features);
    // Add the plan along with its features to the array
    $plansWithFeatures[] = [
        'id' => $plan->id,
        'name' => $plan->name,
        'description' => $plan->description,
        'price' => $plan->price,
        'duration' => $plan->duration,
        'duration_type' => $plan->duration_type,
        'features' => $features,
    ];
}
        $faq = WhoweFaq::where('is_active', 1)->get();
        $categories = WhoweFaqCategory::with('faqs')->get();
        $blog = WhoweBlog::where('is_active', 1)->get();
        $banner = WhoweBanner::where('is_active', 1)->get();
       $homeProperties = WhowePropertyType::where('category', 'Home')->where('is_active', 1)->get();
$commercialProperties = WhowePropertyType::where('category', 'Commercial')->where('is_active', 1)->get();

       
        $amenities = WhoweAmenity::where('is_active', 1)->get();
        $bhk = WhoweBhk::where('is_active', 1)->get();
        $furnishing = WhoweFurnish::where('is_active', 1)->get();
        $propertyAge = WhowePropertyAge::all();
        $availability = WhoweAvailability::all();
        $tenantType = WhoweTenantType::all();
        $testimonials = WhoweTestimonial::join('whowe_users', 'whowe_testimonials.user_id', '=', 'whowe_users.id')
        ->select('whowe_users.first_name','whowe_users.last_name','whowe_users.profile_images','whowe_testimonials.testimonial as content','whowe_testimonials.icon','whowe_users.city') 
        ->get();


        $prefferedgender = DB::table('preffered_gender')->get();
        $roomCategory = DB::table('room_category')->where('status','Active')->get();
        $foodProvided = DB::table('food_provided')->where('status','Active')->get();

$governmentProofs->prepend([
            "id" => 0,
            "name" => "Select Id Proof",
        ]);
        
        
        $data = [

            'roles' => $roles,
            'governmentproof' => $governmentProofs,
            'splash' => $splash,
            'cmsPages' => $cmsPages,
            'subscriptionPlan' => $plansWithFeatures,

            'faqCategoriesWithFaqs' => $this->getFaqDetailsByCategories(),
            'blog' => $blog,
            'banner' => $banner,
            'propertyType' => [
                'home' => $homeProperties,
                'commercial' => $commercialProperties,
            ],
            'amenities' => $amenities,
            'bhk' => $bhk,
            'furnishing' => $furnishing,
            'propertyAge' => $propertyAge,
            'availability' => $availability,
            'tenantType' => $tenantType,
            'testimonials' => $testimonials,
            'prefferedgender' => $prefferedgender,
            'roomCategory' => $roomCategory,
            'foodProvided' => $foodProvided,
        ];

        return response()->json(['status' => 'success',  'statuscode' => 200,
        'message' => 'App config retreived successfully','data' => $data]);
    }
    
    private function extractTextFromHtml($html)
{
    $dom = new \DOMDocument;
    @$dom->loadHTML($html); // Suppress warnings for HTML5 tags

    $features = [];
    $items = $dom->getElementsByTagName('li');

    foreach ($items as $item) {
        $features[] = trim($item->textContent);
    }

    return $features;
}
}
