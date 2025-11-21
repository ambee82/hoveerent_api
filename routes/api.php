<?php

use App\Http\Controllers\AmenityController;
use App\Http\Controllers\ApiController;
use App\Http\Controllers\AppconfigController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\WelcomeController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\SubscriptionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RazorpayController;
use App\Http\Controllers\AddOnController;
use App\Http\Controllers\TestNotificationController;
use Razorpay\Api\Api; 
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\{
   RatingController,
   QrCodeController,
   GoogleAuthController
};
/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/Route::post('/guest/{id}', [PropertyController::class, 'guest']);
// Route::post('/properties/{id}/guest', [PropertyController::class, 'guestProperties']);
Route::get('/razorpay-payments', [RazorpayController::class, 'getPayments']);
Route::get('/appconfig', [AppconfigController::class, 'getDetails']);
Route::get('/subscription', [AppconfigController::class, 'getSubscription']);
Route::get('/gproof', [ApiController::class, 'GovermentProof']);
Route::post('/store-review', [ApiController::class, 'storeUserReview']);

Route::post('/google/signin', [GoogleAuthController::class, 'handleGoogleSignIn'])->name('google.signin');
Route::get('/auth/google/call-back', [GoogleAuthController::class, 'callbackgoogle'])->name('auth.google.call-back');
Route::post('/google-store-address', [GoogleAuthController::class, 'google_store_address'])->name('google.google-store-address');
Route::post('/mobileverify-otp', [GoogleAuthController::class, 'SendOtp']);

Route::post('/resend-otp', [AuthController::class, 'ResendOtp']);
Route::controller(AuthController::class)->group(function () {
Route::post('/register', 'register');

// Add address route
Route::post('/addAddress/{user_id}', 'addAddress');
Route::post('/login', 'login');
Route::post('/loginWithWhoweId', 'loginWithWhoweId');
Route::post('/verifyOTP', 'verifyOTP');
});
 Route::get('/test-notifications', [TestNotificationController::class, 'index']);


// Route::get('subscriptionPlansStatus', [SubscriptionController::class, 'subscriptionPlansStatus']);
Route::middleware(['auth:sanctum'])->group(function () {
   
Route::post('/sendMailOtp', [AuthController::class, 'sendEmailOtp']);
Route::post('/vetifyMailOtp', [AuthController::class, 'verifyMailOtp']);

    Route::post('/test-notifications/store', [TestNotificationController::class, 'store']);

    Route::get('/getRatingPrice', [RazorpayController::class, 'getRatingPrice']);
    
    Route::get('/test-notifications/{id}', [TestNotificationController::class, 'show']);


   Route::delete('/delete-account', [AuthController::class, 'deleteAccount']);
  
   Route::get('/subscriptionPlansStatus', [SubscriptionController::class, 'subscriptionPlansStatus']);
   Route::post('/mark-as-viewed', [VerificationController::class, 'markAsViewed'])->name('markAsViewed');
   // Route::post('/mark', [VerificationController::class, 'mark'])->name('mark');

   Route::get('/addOnDetails', [AddOnController::class, 'planAddOn'])->name('planAddOn');
   Route::get('/addOnOwner', [AddOnController::class, 'planAddOn'])->name('planAddOn');
   Route::post('addOnPayment', [AddOnController::class, 'storeRazorpayPayment'])->name('razorpay.add');
   Route::post('/addOnCancelled', [AddOnController::class, 'handleCancellationAddOn']);
   Route::post('/ratingPaymentCancelled', [AddOnController::class, 'handleCancellationRating']);
   Route::post('storeRatingPayment', [AddOnController::class, 'storeRatingPayment']);
   Route::get('ratingPayments', [AddOnController::class, 'ratingPayments']);
   Route::post('/store-pg-payment', [AddOnController::class, 'storePgPayment'])->name('pgpayment');

   Route::post('/razorpay-my-payments', [RazorpayController::class, 'getMyPayments']);
   Route::post('/razorpay-store-payments', [RazorpayController::class, 'storeMyPayments']);
   Route::post('/paymentCancelled', [RazorpayController::class, 'handleCancellation']);
   

   Route::post('/addAddress', [AuthController::class, 'addAddress']);
   Route::post('/logout', [AuthController::class, 'logout']);
   Route::get('/authvalidate', [AuthController::class, 'AuthValidate']);
  
   Route::post('/changeRole', [ApiController::class, 'changeRole']);
   Route::get('/viewProfile', [ApiController::class, 'viewProfile']);
   Route::post('/editProfile', [ApiController::class, 'editProfile']);
   Route::post('/sendOTP', [ApiController::class, 'sendOTP']);
   Route::post('/verifyOTPForPhoneNumber', [ApiController::class, 'verifyOTPForPhoneNumber']);
   Route::post('/updatePhoneNumber', [ApiController::class, 'updatePhoneNumber']);
   Route::resource('properties', PropertyController::class);
  
   Route::post('/properties/addLocationDetails', [PropertyController::class, 'addPropertyLocation']);
   Route::post('/properties/addRentDetails', [PropertyController::class, 'addPropertyRent']);
   Route::post('/properties/addAmenitiesDetails', [PropertyController::class, 'addPropertyAmenity']);
   Route::post('/properties/addMediaDetails', [PropertyController::class, 'addPropertyMedia']);
   Route::put('/properties/deactivate/{id}', [PropertyController::class, 'deactivateProperty']);

   Route::put('/properties/updateProperty/{id}', [PropertyController::class, 'updateProperty']);
   Route::put('/properties/updateLocationDetails/{id}', [PropertyController::class, 'updatePropertyLocation']);
   Route::put('/properties/updateRentDetails/{id}', [PropertyController::class, 'updatePropertyRent']);

   Route::get('/rememberDetails', [PropertyController::class, 'RememberDetails']);
   Route::post('/rememberProperty', [PropertyController::class, 'RememberProperty']);

   Route::put('/properties/updateMediaDetails/{id}', [PropertyController::class, 'updatePropertyMedia']);
   Route::get('/getAmenities', [AmenityController::class, 'getAmenities']);
   Route::resource('home', HomeController::class);
   Route::post('/home', [HomeController::class, 'index']);
   Route::post('/properties/search', [PropertyController::class, 'search']);
   Route::post('/properties/favorite', [PropertyController::class, 'favorite']);
   Route::delete('/properties/delete/{id}', [PropertyController::class, 'Delete']);
   Route::get('/myFavorites', [PropertyController::class, 'myFavourites']);
   Route::post('/properties/addpropertyimage', [PropertyController::class, 'AddPropertiesImage']);

   Route::resource('verification', VerificationController::class);
   Route::get('/autoFillList', [VerificationController::class, 'autoFillList']);
   Route::get('/getTenantVerificationList', [VerificationController::class, 'getTenantVerificationProperties']);
   Route::get('/getEnrollmentRestrictions', [VerificationController::class, 'getEnrollmentRestrictions']);
   Route::post('/getTenantSingleVerificationList', [VerificationController::class, 'getTenantSingleVerificationProperties']);
   Route::get('/getOwnerVerificationList', [VerificationController::class, 'getOwnerVerificationProperties']);
   Route::put('/verification/{id}/accept', [VerificationController::class, 'accept']);
   Route::put('/verification/{id}/reject', [VerificationController::class, 'reject']);
   Route::put('/verification/{id}/rejectPermanently', [VerificationController::class, 'rejectPermanently']);
   Route::resource('notifications', NotificationController::class);
   Route::get('notifications', [NotificationController::class, 'getNotifications']);

   Route::post('/verificationdelete', [VerificationController::class, 'deleteVerification']);


   Route::put('notifications/{id}/read', [NotificationController::class, 'markAsRead']);
   Route::put('/markAllRead', [NotificationController::class, 'markAllRead']);

   Route::resource('enrollments', EnrollmentController::class);
   Route::post('/sendTenantEnrollment', [EnrollmentController::class, 'sendTenantEnrollment']);
   Route::post('/addOwnerEnrollment', [EnrollmentController::class, 'addOwnerEnrollment']);
   Route::post('/generateAcceptanceCode', [EnrollmentController::class, 'generateAcceptanceCode']);
   Route::post('/deleteAllVerification', [EnrollmentController::class, 'deleteAllVerification']);
   Route::get('/getOwnerEnrollmentList', [EnrollmentController::class, 'getOwnerEnrollmentList']);
   Route::get('/getTenantEnrollmentList', [EnrollmentController::class, 'getTenantEnrollmentList']);
   Route::post('/sendOwnerEnrollment', [EnrollmentController::class, 'sendOwnerEnrollment']);
   Route::post('/getAcceptanceCode', [EnrollmentController::class, 'getAcceptanceCode']);
   Route::post('/submitAcceptanceCode', [EnrollmentController::class, 'submitAcceptanceCode']);
   Route::post('/rejectEnrollment', [EnrollmentController::class, 'rejectEnrollment']);
   Route::post('/rejectEnrollmentPermanently', [EnrollmentController::class, 'rejectEnrollmentPermanently']);
   Route::post('/rejectEnrollmentByTenant', [EnrollmentController::class, 'rejectEnrollmentByTenant']);
   Route::post('/rejectEnrollmentPermanentlyByTenant', [EnrollmentController::class, 'rejectEnrollmentPermanentlyByTenant']);
   Route::post('/resendEnrollment', [EnrollmentController::class, 'resendEnrollment']);
   Route::get('/getEnrollmentHistory', [EnrollmentController::class, 'getEnrollmentHistory']);

   Route::post('/cancelEnrollment', [EnrollmentController::class, 'cancelEnrollment']);
   Route::post('/cancelEnrollmentByTenant', [EnrollmentController::class, 'cancelEnrollmentByTenant']);

   Route::post('/deleteEnrollment', [EnrollmentController::class, 'deleteEnrollment']);
   Route::post('/deleteEnrollmentByTenant', [EnrollmentController::class, 'deleteEnrollmentByTenant']);

   Route::resource('rating', RatingController::class);
   Route::get('/getRatingCategory/{enrollment}', [RatingController::class, 'getRatingCategory']);
   Route::post('/tenantRating', [RatingController::class, 'tenantRating']);
   Route::post('/ownerRating', [RatingController::class, 'ownerRating']);
   Route::get('/getOwnerRating', [RatingController::class, 'getOwnerRating']);
   Route::get('/getTenantRating', [RatingController::class, 'getTenantRating']);
   Route::get('/getAllRatingsAndReviews', [RatingController::class, 'getAllRatingsAndReviews']);
   Route::post('/getPropertyRatingsAndReviews', [RatingController::class, 'getPropertyRatingsAndReviews']);
   Route::post('/updateReview', [RatingController::class, 'updateReview']);
   Route::get('/getTenantEnrolledproperties', [RatingController::class, 'getTenantEnrolledproperties']);

   Route::post('/getUserDetails', [RatingController::class, 'getDetails']);
   Route::post('/getRatingDetails', [RatingController::class, 'GetOverallRating']);

   Route::post('/qrcode', [QrCodeController::class, 'show']);

   Route::post('/update-room-price', [AddOnController::class, 'updateRoomPrice']);

   Route::post('/send-notification', [NotificationController::class, 'OnetoOnePushNotification']);
});
Route::post('/guesthome', [HomeController::class, 'guesthome']);
Route::post('/properties/guestsearch', [PropertyController::class, 'guestsearch']);
Route::get('/send-notification', [QrCodeController::class, 'notifyPush']);

Route::post('/send-message', [NotificationController::class, 'sendNotification']);

Route::get('/get-blogs', [BlogController::class, 'blog']);
Route::post('/get-blogs', [BlogController::class, 'blog']);
Route::get('/get-blog-details', [BlogController::class, 'blogDetail']);
Route::get('/get-faq', [FaqController::class, 'faq']);
Route::get('/search-faq', [FaqController::class, 'search']);