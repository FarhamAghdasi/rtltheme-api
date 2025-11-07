<?php
/**
 * =============================================================================
 * RTL-Theme API – Authentication Helper
 * =============================================================================
 *
 * Provides static methods for token validation and extraction from HTTP headers
 * or query parameters. Supports Bearer token format and fallback to `token` GET param.
 *
 * @package RTLThemeAPI
 * @author  Farham Aghdasi
 * @version 1.1
 */
class Auth
{
    /**
     * Validate a given token against the allowed list.
     *
     * @param string $token The token to validate
     * @return bool True if token is authorized
     */
    public static function validateToken($token): bool
    {
        return isset(ALLOWED_TOKENS[$token]);
    }

    /**
     * Extract authentication token from Authorization header or query string.
     *
     * Supports:
     *  - `Authorization: Bearer <token>`
     *  - `?token=<token>`
     *
     * @return string|null Token if found, null otherwise
     */
    public static function getTokenFromHeader(): ?string
    {
        $headers = getallheaders();

        if (isset($headers['Authorization'])) {
            return str_replace('Bearer ', '', $headers['Authorization']);
        }

        return $_GET['token'] ?? null;
    }
}
?>