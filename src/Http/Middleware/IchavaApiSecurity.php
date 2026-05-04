<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Ichava\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hardens Ichava API responses: CORS, request-size limits, SQL/XSS/path-traversal
 * pattern detection, and the standard security headers (CSP, X-Frame-Options,
 * HSTS, Permissions-Policy, …).
 */
final class IchavaApiSecurity
{
    /**
     * Suspicious SQL patterns to block
     */
    private const SQL_PATTERNS = [
        '/(\bUNION\b.*\bSELECT\b)/i',
        '/(\bSELECT\b.*\bFROM\b)/i',
        '/(\bINSERT\b.*\bINTO\b)/i',
        '/(\bUPDATE\b.*\bSET\b)/i',
        '/(\bDELETE\b.*\bFROM\b)/i',
        '/(\bDROP\b.*\b(TABLE|DATABASE)\b)/i',
        '/(\bEXEC\b|\bEXECUTE\b)/i',
        '/(--|\#|\/\*)/i',
        '/(\bOR\b\s+\d+\s*=\s*\d+)/i',
        '/(\bAND\b\s+\d+\s*=\s*\d+)/i',
    ];

    /**
     * Suspicious XSS patterns to block
     */
    private const XSS_PATTERNS = [
        '/<script\b[^>]*>/i',
        '/javascript:/i',
        '/on\w+\s*=/i',
        '/<iframe\b/i',
        '/<object\b/i',
        '/<embed\b/i',
        '/<form\b/i',
        '/data:text\/html/i',
        '/expression\s*\(/i',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Validate Content-Type for POST/PUT/PATCH
        if (in_array($request->method(), ['POST', 'PUT', 'PATCH'])) {
            if (!$this->isValidContentType($request)) {
                return $this->errorResponse(
                    'Invalid Content-Type. Expected application/json.',
                    Response::HTTP_UNSUPPORTED_MEDIA_TYPE
                );
            }
        }

        // 2. Check request size
        $maxSize = config('ichava.security.max_request_size', 1048576); // 1MB default
        if ($request->header('Content-Length') && (int)$request->header('Content-Length') > $maxSize) {
            return $this->errorResponse(
                'Request body too large.',
                Response::HTTP_REQUEST_ENTITY_TOO_LARGE
            );
        }

        // 3. Detect SQL injection attempts
        if ($this->detectSqlInjection($request)) {
            return $this->errorResponse(
                'Potentially malicious request detected.',
                Response::HTTP_BAD_REQUEST
            );
        }

        // 4. Detect XSS attempts
        if ($this->detectXss($request)) {
            return $this->errorResponse(
                'Potentially malicious content detected.',
                Response::HTTP_BAD_REQUEST
            );
        }

        // 5. Detect path traversal
        if ($this->detectPathTraversal($request)) {
            return $this->errorResponse(
                'Invalid path detected.',
                Response::HTTP_BAD_REQUEST
            );
        }

        // Process the request
        $response = $next($request);

        // 6. Add security headers
        $response = $this->addSecurityHeaders($response);

        // 7. Pretty print JSON for browser requests
        if ($response instanceof JsonResponse && $this->shouldPrettyPrint($request)) {
            $response->setEncodingOptions(
                $response->getEncodingOptions() | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            );
        }

        return $response;
    }

    /**
     * Check if Content-Type is valid for JSON API
     */
    private function isValidContentType(Request $request): bool
    {
        $contentType = $request->header('Content-Type', '');
        
        // Allow empty body requests
        if (empty($request->getContent())) {
            return true;
        }

        return str_contains($contentType, 'application/json') 
            || str_contains($contentType, 'application/x-www-form-urlencoded')
            || str_contains($contentType, 'multipart/form-data');
    }

    /**
     * Detect potential SQL injection patterns
     */
    private function detectSqlInjection(Request $request): bool
    {
        $inputs = $this->getAllInputs($request);

        foreach ($inputs as $value) {
            if (!is_string($value)) {
                continue;
            }

            foreach (self::SQL_PATTERNS as $pattern) {
                if (preg_match($pattern, $value)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Detect potential XSS patterns
     */
    private function detectXss(Request $request): bool
    {
        $inputs = $this->getAllInputs($request);

        foreach ($inputs as $value) {
            if (!is_string($value)) {
                continue;
            }

            foreach (self::XSS_PATTERNS as $pattern) {
                if (preg_match($pattern, $value)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Detect path traversal attempts
     */
    private function detectPathTraversal(Request $request): bool
    {
        $inputs = $this->getAllInputs($request);
        $path = $request->path();

        // Check URL path
        if (str_contains($path, '..') || str_contains($path, '%2e%2e')) {
            return true;
        }

        // Check inputs
        foreach ($inputs as $value) {
            if (!is_string($value)) {
                continue;
            }

            if (str_contains($value, '../') || 
                str_contains($value, '..\\') ||
                str_contains($value, '%2e%2e') ||
                str_contains($value, '....')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get all input values (query, body, headers)
     */
    private function getAllInputs(Request $request): array
    {
        return array_merge(
            $request->query(),
            $request->post(),
            $request->input() ?? []
        );
    }

    /**
     * Add security headers to response
     */
    private function addSecurityHeaders(Response $response): Response
    {
        $headers = [
            // Prevent MIME type sniffing
            'X-Content-Type-Options' => 'nosniff',
            
            // Prevent clickjacking
            'X-Frame-Options' => 'DENY',
            
            // XSS protection
            'X-XSS-Protection' => '1; mode=block',
            
            // Referrer policy
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            
            // Content Security Policy for API
            'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'none'",
            
            // Cache control for API responses
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            
            // API version header
            'X-Ichava-API-Version' => '1.0',
            
            // Strict Transport Security (HTTPS)
            'Strict-Transport-Security' => 'max-age=31536000; includeSubDomains',

            // Restrict browser feature access
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
        ];

        // Add CORS headers if configured
        if (config('ichava.api.cors.enabled', true)) {
            $headers = array_merge($headers, $this->getCorsHeaders());
        }

        foreach ($headers as $key => $value) {
            $response->headers->set($key, $value);
        }

        return $response;
    }

    /**
     * Get CORS headers
     */
    private function getCorsHeaders(): array
    {
        $allowedOrigins = config('ichava.api.cors.allowed_origins', config('app.url', ''));
        $allowedMethods = config('ichava.api.cors.allowed_methods', 'GET, POST, PUT, DELETE, OPTIONS');
        $allowedHeaders = config('ichava.api.cors.allowed_headers', 'Content-Type, Authorization, X-Requested-With, Accept');

        return [
            'Access-Control-Allow-Origin' => is_array($allowedOrigins) ? implode(', ', $allowedOrigins) : $allowedOrigins,
            'Access-Control-Allow-Methods' => $allowedMethods,
            'Access-Control-Allow-Headers' => $allowedHeaders,
            'Access-Control-Max-Age' => '86400',
        ];
    }

    /**
     * Determine if response should be pretty printed
     * 
     * Pretty print is ENABLED BY DEFAULT for better developer experience.
     * Can be disabled with ?pretty=0 or ?pretty=false if needed.
     */
    private function shouldPrettyPrint(Request $request): bool
    {
        // Check for explicit disable: ?pretty=0 or ?pretty=false
        if ($request->has('pretty')) {
            $pretty = $request->query('pretty');
            
            // Only disable if explicitly set to 0 or false
            if ($pretty === '0' || $pretty === 'false') {
                return false;
            }
        }

        // Pretty print is enabled by default (configurable)
        return config('ichava.api.pretty_print', true);
    }

    /**
     * Create error JSON response
     */
    private function errorResponse(string $message, int $status): JsonResponse
    {
        return new JsonResponse([
            'success' => false,
            'error' => [
                'message' => $message,
                'code' => $status,
            ],
        ], $status, [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
        ]);
    }
}

