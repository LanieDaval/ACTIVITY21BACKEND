<?php

namespace App\Utils;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Exception;

class JWTToken {
    
    public static function generateToken($userId) {
        $issuedAt = time();
        $expire = $issuedAt + JWT_EXPIRE;
        
        $payload = array(
            'userId' => $userId,
            'iat' => $issuedAt,
            'exp' => $expire
        );
        
        return JWT::encode($payload, JWT_SECRET, 'HS256');
    }

    public static function verifyToken($token) {
        try {
            $decoded = JWT::decode($token, new Key(JWT_SECRET, 'HS256'));
            return $decoded;
        } catch (Exception $e) {
            return null;
        }
    }

    public static function extractTokenFromHeader($authHeader) {
        if (empty($authHeader)) {
            return null;
        }

        $parts = explode(' ', $authHeader);
        if (count($parts) !== 2 || strtolower($parts[0]) !== 'bearer') {
            return null;
        }

        return $parts[1];
    }
}
