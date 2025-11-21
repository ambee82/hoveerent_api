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
use Illuminate\Support\Facades\Auth;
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
    $features = $this->extractTextFromHtml(
        auth()->check() && auth()->user()->role == 1 
            ? $plan->features 
            : $plan->tenant_features
    );

    $featureImages = [];
    foreach ($features as $feature) {
        $text = is_array($feature) ? ($feature['text'] ?? '') : $feature;
        $trimmed = trim($text);
        $lowerText = strtolower($trimmed);

        // Default to positive (ok.jpg)
        $image = url('sub-images/ok.jpg');
        $cleanText = $trimmed;

        // Negative indicators
        $negativeKeywords = ['no', 'not', 'limited', 'standard'];
        // $negativeKeywords = ['no', 'not', 'limited', 'basic', 'standard'];
        foreach ($negativeKeywords as $keyword) {
            if (str_starts_with($lowerText, $keyword.' ') || 
                str_contains(' '.$lowerText.' ', ' '.$keyword.' ')) {
                $image = url('sub-images/no.jpg');
                break;
            }
        }

        // Force positive for certain patterns
        $positivePatterns = [
            '/^all .* features$/i',
            '/^plan valid for/i',
            '/Basic /i',
            '/early access/i',
            '/personalized/i',
            '/direct chat/i',
            '/bookmark/i'
        ];
        
        foreach ($positivePatterns as $pattern) {
            if (preg_match($pattern, $trimmed)) {
                $image = url('sub-images/ok.jpg');
                break;
            }
        }

        $featureImages[] = [
            'image' => $image,
            'text' => $cleanText
        ];
    }

    $plansWithFeatures[] = [
        'id' => $plan->id,
        'name' => $plan->name,
        'image' => $plan->image,
        'color_code' => $plan->color_code,
        'description' => $plan->description,
        'price' => $plan->price,
        'duration' => $plan->duration,
        'duration_type' => $plan->duration_type,
        'features' => $features,
        'features_image' => $featureImages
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
    if (empty($html)) {
        return [];
    }

    // Load HTML safely
    $dom = new \DOMDocument();
    @$dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));

    $features = [];
    $items = $dom->getElementsByTagName('li');

    foreach ($items as $item) {
        $text = $item->textContent;

        // Normalize encoding to remove broken emoji characters like �
        $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
        $text = preg_replace('/[\x{FFFD}]/u', '', $text); // Remove '�'

        // Remove common emoji (if still there) — customize if needed
        $text = preg_replace('/[✅❌]/u', '', $text);

        // Remove &nbsp; and trim whitespace
        $text = str_replace('&nbsp;', '', $text);
        $text = trim($text);

        if (!empty($text)) {
            $features[] = $text;
        }
    }

    return $features;
}

}
