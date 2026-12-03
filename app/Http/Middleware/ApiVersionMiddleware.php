<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiVersionMiddleware
{
    /**
     * Resolve, validate, and attach the API version to the request and response.
     */
    public function handle(Request $request, Closure $next, ?string $routeVersion = null): Response
    {
        $headerVersion = $this->extractHeaderVersion($request);
        $supportedVersions = config('api.supported_versions', ['v1']);
        $defaultVersion = config('api.default_version', 'v1');

        $version = $routeVersion !== null
            ? $this->normalizeVersion($routeVersion)
            : ($headerVersion ?? $this->normalizeVersion($defaultVersion));

        if (! in_array($version, $supportedVersions, true)) {
            return response()->json([
                'message' => 'Unsupported API version.',
                'requested_version' => $version,
                'supported_versions' => $supportedVersions,
            ], Response::HTTP_BAD_REQUEST);
        }

        if ($routeVersion !== null && $headerVersion !== null && $headerVersion !== $version) {
            return response()->json([
                'message' => 'API version mismatch between URL and header.',
                'url_version' => $version,
                'header_version' => $headerVersion,
            ], Response::HTTP_BAD_REQUEST);
        }

        $request->attributes->set('api_version', $version);

        $response = $next($request);

        $response->headers->set(config('api.header', 'X-API-Version'), $version);

        $deprecatedVersions = config('api.deprecated_versions', []);
        if (array_key_exists($version, $deprecatedVersions)) {
            $response->headers->set('Deprecation', 'true');

            if (! empty($deprecatedVersions[$version])) {
                $response->headers->set('Sunset', $deprecatedVersions[$version]);
            }
        }

        return $response;
    }

    private function extractHeaderVersion(Request $request): ?string
    {
        $raw = $request->header('X-API-Version') ?? $request->header('Accept-Version');

        if ($raw === null || trim($raw) === '') {
            return null;
        }

        return $this->normalizeVersion($raw);
    }

    private function normalizeVersion(string $version): string
    {
        $normalized = strtolower(trim($version));

        if (ctype_digit($normalized)) {
            return 'v'.$normalized;
        }

        return $normalized;
    }
}
