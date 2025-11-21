<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Google\Cloud\Dialogflow\V2\SessionsClient;
use Google\Cloud\Dialogflow\V2\TextInput;
use Google\Cloud\Dialogflow\V2\QueryInput;

class DialogflowController extends Controller
{
    public function detectIntent(Request $request)
    {
        $request->validate([
            'message' => 'required|string',
            'sessionId' => 'required|string'
        ]);

        try {
            
          // Then in detectIntent():
            $sessionClient = new SessionsClient([
                'credentials' => [
                'type' => 'service_account',
                'project_id' => 'hoveerent-rnut',
                'private_key_id' => 'f43a54439d6283f9f23e08ddb343e2039f67d6f9',
                'private_key' => "-----BEGIN PRIVATE KEY-----\nMIIEvQIBADANBgkqhkiG9w0BAQEFAASCBKcwggSjAgEAAoIBAQCeZjtIZEAN1yZU\nN30cBTuzb95hRTRRQEBHxXImSWZG7rInwqHzcRT58v0zT/gnBn5HzjM1wCV0Bw1l\nQ537vlzQD5+biyj5oEyhtYi4Cqa/1L20ybMv1FXA4Fye2VC4TigwYz0hkYTKC++7\nj22y1DJTt259K6bT8nSLLCdYL0dw/PIuTFlyRiyjks1KMM3DtoGqmG609Gnr/anA\nKp+aRZc/F8dqPHJjd1koG7Tqb8kbwrDL/egwTnC/xRtGaFVERqSYZ/v1bZz87mC4\nk66pvEt22p+DPLfqHu9j5l8ELKK9bqeG1raMboj6IkcriwTjWMSu0FTuRUJsxyuo\nm79cv/cVAgMBAAECggEAPrq5y4d4HoMP+NYow8oGxJ8O8HKZr3vEeSfmducmi/zH\nrRtVS7WC2yGxyHppCft2UzWD7kt0CakpUuseS64tz3AAg3bu+TzUXE4qIMiHFP1J\nS6l9PvnWJBY2V+o0H2lEXTVP5lVcwy9K93prtSB39dN0/DknTlR8dwk7Y58FqebC\nR4+AAriPJ/X7cSAd+MaqXjTQ8AbaOEWA5hfCkkcmD8HRRC8C9CZMVWfU+Cgqfc1J\nmE7XlQHW5cjmAi+hOqGAjgY4SYnmhtcH3ViOsqEUNn2O+RYHA//sKRbN3suUxAfJ\nf0w73yZ5Rahap1a/mGwWM8Kp3qVfXVDOV6f5Cmr12QKBgQDdKZ+hG4Sj9MNO8yUI\neOytyrpjrI7p4v1d+qSx9Ud7lOPXZyjTvUTNIR6pSbeW/jMVQ1rM/FNXbC+WaaQj\nKdZvo8y62Sw4Ps7fsItP/wB96ZSo656bvu05niyu7n35NIpUhwGPl5jdyo9Eeg4f\noBaxy5ZlpGlrEScu69sHlfB6HwKBgQC3Wa5wyT9BswBN9T4pseBiYBAUaiWZ7Qfc\nFIEgxu0ZkJkgxxVdPfdcT2K8SPs9/dd/3Ea0gTLofFKgRcIXNmd+1qwyan3gYrEa\nhmu3MOF+Sst7d+f3u3hAwqNtE0ftYWR/HlBWSby1qOFsUNmkyFxYIbGfk+H57tPk\nli7ZF43QSwKBgBQBN9cyzgSmlyQFCkyB46a0t7dcXHD7fz+I9GzEavratOE/C4pb\njGWhoUxexqR5ydUaipQQHtnBh2xrkdU8a5Edl98u1bkgtUW2imNqBXleL3w4E9iy\npHKZxCDuoaZxAjIzJAkBBWrKb7sZ7z0dFfBvIeN/w6lTm9+6pc1B2saxAoGAJGw5\nXghse4Wuqs3sImZGl+RTbWrEu3Y92HduS2+ZDDoQYVWLJfG4YOsYRyUMW/1AQRMm\nLJd54HtKArK44tmY57aHkKBdDyUr34QSg9q/ANKk54sjVrA0LFE+G933rO1rBGGm\nPe36AfBhj53kDnsK9SsEWRoMixTpnQBEoDWwo08CgYEAyv1J4gmH8p0mG0UMqOew\ngIaNPhHIt4L7OPnFfOz1ltYSuLy3tH72+Sv++GHVn+hUzRjRbXiFdTZnbzg55atp\nv8X/BSIw9hFWCBTp8L30QkxrO1HSxLk8Sb1Gc1tQzA75jGQTIV+C5b6NxBTs2sIp\n/GZackqs12ZyKrdubHdv/TY=\n-----END PRIVATE KEY-----\n",
                'client_email' => 'hoveerent-825@hoveerent-rnut.iam.gserviceaccount.com',
                'client_id' => '117050127328627495362',
                'auth_uri' => 'https://accounts.google.com/o/oauth2/auth',
                'token_uri' => 'https://oauth2.googleapis.com/token',
                'auth_provider_x509_cert_url' => 'https://www.googleapis.com/oauth2/v1/certs',
                'client_x509_cert_url' => 'https://www.googleapis.com/robot/v1/metadata/x509/hoveerent-825%40hoveerent-rnut.iam.gserviceaccount.com'
    ]
            ]);

            $session = $sessionClient->sessionName('hoveerent-rnut', $request->sessionId);
            
            $textInput = (new TextInput())
                ->setText($request->message)
                ->setLanguageCode('en');

            $queryInput = (new QueryInput())
                ->setText($textInput);

            $response = $sessionClient->detectIntent($session, $queryInput);
            $queryResult = $response->getQueryResult();

            return response()->json([
                'response' => $queryResult->getFulfillmentText(),
                'intent' => $queryResult->getIntent()->getDisplayName(),
                'confidence' => $queryResult->getIntentDetectionConfidence()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Dialogflow Error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}