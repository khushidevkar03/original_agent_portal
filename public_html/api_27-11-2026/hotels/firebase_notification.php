<?php

require_once __DIR__ . '/../../../vendor/autoload.php';


use Firebase\JWT\JWT; 

if (class_exists('Firebase\JWT\JWT')) {
  
} else {
 
}


function getAccessToken($serviceAccountPath) {
    $now = time();
   
    $serviceAccount = json_decode(file_get_contents($serviceAccountPath), true);
    
  
    $payload = [
        "iss" => $serviceAccount["client_email"],
        "sub" => $serviceAccount["client_email"],
        "aud" => "https://oauth2.googleapis.com/token",
        "iat" => $now,
        "exp" => $now + 3600,
        "scope" => "https://www.googleapis.com/auth/firebase.messaging"
    ];
    
    
    $jwt = JWT::encode($payload, $serviceAccount["private_key"], "RS256"); 

    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "https://oauth2.googleapis.com/token");
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/x-www-form-urlencoded"]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        "grant_type" => "urn:ietf:params:oauth:grant-type:jwt-bearer",
        "assertion" => $jwt
    ]));

    $result = json_decode(curl_exec($ch), true);
    curl_close($ch);
    
    return $result["access_token"] ?? null;
}


function sendFirebaseNotification($token, $title, $body) {
    $serviceAccountPath = __DIR__ . "/firebase-service-account.json"; 
    $accessToken = getAccessToken($serviceAccountPath);

    if (!$accessToken) {
        return ["success" => false, "message" => "Failed to obtain access token"];
    }

    $projectId = "cotrav-super"; 
    $url = "https://fcm.googleapis.com/v1/projects/$projectId/messages:send";

    $notification = [
        "message" => [
            "token" => $token, 
            "notification" => [
                "title" => $title,
                "body" => $body
            ]
        ]
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer $accessToken",
        "Content-Type: application/json"
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($notification));

    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $decodedResponse = json_decode($response, true);

    if ($httpcode == 200) {
        return ["success" => true, "response" => $decodedResponse];
    } else {
        return ["success" => false, "response" => $decodedResponse];
    }
}






?>
