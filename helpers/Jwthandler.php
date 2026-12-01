<?php

class JWThandler
{
    private $secret_key;
    private $access_token_expiry = 900;
    private $refresh_token_expiry = 604800;

    public function __construct($secret_key)
    {
        if (!is_string($secret_key) || $secret_key == "") {
            throw new InvalidArgumentException("Secret key must be a non-empty string");
        }

        $this->secret_key = $secret_key;
    }

    private function base64URLEncode($data)
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64URLdecode($data)
    {
        if (!is_string($data) || $data == "") {
            throw new InvalidArgumentException("input data must be in string");
        }
        $reminder = strlen($data) % 4;
        if ($reminder > 0) {
            $data .= str_repeat('=', 4 - $reminder);
        }
        $data = strtr($data, '-_', '+/');
        $decoded = base64_decode($data, true);
        if ($decoded === false) {
            throw new Exception("Invalid Base64 string");
        }

        return $decoded;
    }

    private function encode($payload)
    {
        if (!is_array($payload)) {
            throw new InvalidArgumentException("Payload must be an array");
        }

        $payloadJson = json_encode($payload, JSON_THROW_ON_ERROR);
        $header = json_encode(
            [
                'alg' => 'HS256',
                'typ' => 'JWT',
            ],
            JSON_THROW_ON_ERROR
        );

        $headerEncoded = $this->base64URLEncode($header);
        $payloadEncoded = $this->base64URLEncode($payloadJson);

        $signingInput = $headerEncoded . '.' . $payloadEncoded;
        $signature = hash_hmac(
            'sha256',
            $signingInput,
            $this->secret_key,
            true,
        );
        $signatureEncoded = $this->base64URLEncode($signature);

        return $signingInput . '.' . $signatureEncoded;
    }

    private function decode($token)
    {
        if (!is_string($token) || $token == "") {
            throw new InvalidArgumentException("Invalid Token Format");
        }

        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new Exception("Invalid token format");
        }

        [$headerEncoded, $payloadEncoded, $signatureEncoded] = $parts;

        $signingInput = $headerEncoded . '.' . $payloadEncoded;

        $expectedSignature = $this->base64URLEncode(
            hash_hmac(
                'sha256',
                $signingInput,
                $this->secret_key,
                true,
            )
        );

        if (!hash_equals($expectedSignature, $signatureEncoded)) {
            throw new Exception("Invalid Signature");
        }


        $header = json_decode(
            $this->base64URLdecode($headerEncoded),
            true
        );

        if (
            json_last_error() !== JSON_ERROR_NONE ||
            !is_array($header) ||
            ($header['alg'] ?? '') !== 'HS256'
        ) {
            throw new Exception("Invalid or unsupported token algorithm");
        }

        $payload = json_decode(
            $this->base64URLDecode($payloadEncoded),
            true
        );

        if (!is_array($payload) || json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("Invalid Token Payload");
        }

        if (isset($payload['nbf'])) {
            if (!is_numeric($payload['nbf'])) {
                throw new Exception("Invalid nbf claim");
            }

            if (time() < $payload['nbf']) {
                throw new Exception("Token not yet valid");
            }
        }

        if (isset($payload['iat'])) {
            if (!is_numeric($payload['iat'])) {
                throw new Exception("Invalid iat claim");
            }

            if ($payload['iat'] > time()) {
                throw new Exception("Token issued in the future");
            }
        }

        if (!isset($payload['exp']) || !is_numeric($payload['exp'])) {
            throw new Exception("Missing or invalid exp claim");
        }

        if (time() >= $payload['exp']) {
            throw new Exception("Token expired");
        }

        return $payload;
    }


    public function generateAccessToken($userId, $role)
    {
        $now = time();
        $payload = [
            "user_id" => $userId,
            "role" => $role,
            "token_type" => "access",
            "iat" => $now,
            "exp" => $now + $this->access_token_expiry,
        ];

        return $this->encode($payload);
    }

    public function generateRefreshToken($userId)
    {
        $now = time();
        $payload = [
            "user_id" => $userId,
            "token_type" => "refresh",
            "iat" => $now,
            "exp" => $now + $this->refresh_token_expiry,
        ];

        return $this->encode($payload);
    }


    public function validateAccessToken($token)
    {
        $payload = $this->decode($token);
        if (($payload["token_type"] ?? "") !== "access") {
            throw new Exception("Invalid Access Token");
        }
        if (!isset($payload['user_id'])) {
            throw new Exception("Access token missing user ID");
        }

        return $payload;
    }

    public function validateRefreshToken($token)
    {
        $payload = $this->decode($token);
        if (($payload['token_type'] ?? '') !== 'refresh') {
            throw new Exception("Invalid refresh token");
        }
        if (!isset($payload['user_id'])) {
            throw new Exception("Refresh token missing user ID");
        }

        return $payload;
    }
}
