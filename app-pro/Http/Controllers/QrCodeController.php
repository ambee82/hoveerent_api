<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
// use SimpleSoftwareIO\QrCode\Facades\QrCode;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Http;
class QrCodeController extends Controller
{
    public function show(Request $request)
    {
        try {
            // Get verification ID from the request
            $verificationId = $request->input('verfi_id');
    
            // Generate QR code with the dynamic URL
            $qrCode = QrCode::size(200)
                ->style('round')
                ->eye('circle')
                ->color(0, 0, 255)
                ->margin(1)
                ->generate('http://hovee.in/beta/public/owner-enrollment-form/' . $verificationId);
            
            // Convert QR code to base64
            $qrCodeBase64 = 'data:image/png;base64,' . base64_encode($qrCode);
    
            // Return response with base64 encoded image data
            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'QR Code generated successfully',
                'image' => $qrCodeBase64,
            ]);
    
        } catch (\Exception $e) {
            // Handle any exceptions
            return response()->json([
                'status' => 'failed',
                'statuscode' => 500,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function generate() {
        $qrCodes = [];
        $qrCodes['simple'] = QrCode::size(120)->generate('https://www.binaryboxtuts.com/');
        $qrCodes['changeColor'] = QrCode::size(120)->color(255, 0, 0)->generate('https://www.binaryboxtuts.com/');
        $qrCodes['changeBgColor'] = QrCode::size(120)->backgroundColor(255, 0, 0)->generate('https://www.binaryboxtuts.com/');
         
        $qrCodes['styleDot'] = QrCode::size(120)->style('dot')->generate('https://www.binaryboxtuts.com/');
        $qrCodes['styleSquare'] = QrCode::size(120)->style('square')->generate('https://www.binaryboxtuts.com/');
        $qrCodes['styleRound'] = QrCode::size(120)->style('round')->generate('https://www.binaryboxtuts.com/');
     
        $qrCodes['withImage'] = QrCode::size(200)->format('png')->merge('/public/img/barcode.png', .4)->generate('https://www.binaryboxtuts.com/');
         
        return view('qrcode', $qrCodes);
 
    }

    public function notifyPush(Request $request){
        $message = $request->message;
        $title = $request->title;

        $result = $this->SendPushNotification($message, $title);

        if ($result) {
            // Notification sent successfully
            return response()->json(['success' => true]);
        } else {
            // Failed to send notification
            return response()->json(['success' => false]);
        }
    }
    
    function SendPushNotification($message = NULL, $title = NULL){
        
        $fcmUrl = 'https://fcm.googleapis.com/fcm/send';
       
        
        $notification = [
            'title' => $title ?: 'Test',
            'body' => $message
        ];
        
        $extraData = [
            'message' => $notification,
            'moredata' => 'Nothing'
        ];
        
        $fcmNotification = [
            'to' => 'fX9Ps0GQRxa_qK7EdIZB3w:APA91bHPptAx9lp5yEBVM_8oyWMt3hMDL4ouSvlfI2qHTh8_o4ha3BmJi0kGKxvOLlava6LdjvtrHPCOABQrK-6_dkd7Nf1g9b6F158JshGiI0_jMsHLNMhE-haTWcwawpgKkeMddjZc',
            'notification' => $notification,
            'data' => $extraData
        ];
        
        $response = Http::withHeaders([
            'Authorization' => 'key=AIzaSyBS7a8hQ_y_gAkNm7NfylEdyriREN677js',
            'Content-Type' => 'application/json',
        ])
        ->post($fcmUrl, $fcmNotification);
        
        echo $response->body();

    }

   
}
