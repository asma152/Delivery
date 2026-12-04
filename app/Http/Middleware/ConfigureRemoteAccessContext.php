<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class ConfigureRemoteAccessContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $this->configureUrlGeneration($request);
        $this->configureViteAssetDelivery($request);

        return $next($request);
    }

    private function configureUrlGeneration(Request $request): void
    {
        $scheme = $this->requestScheme($request);
        $host = $this->requestHost($request);

        if ($host === '') {
            return;
        }

        URL::forceRootUrl($scheme . '://' . $host);
        URL::forceScheme($scheme);
    }

    private function configureViteAssetDelivery(Request $request): void
    {
        $hotFile = public_path('hot');
        $fallbackHotFile = storage_path('framework/vite.remote.hot');

        if (! is_file($hotFile)) {
            Vite::useHotFile($hotFile);

            return;
        }

        $hotUrl = trim((string) file_get_contents($hotFile));
        $hotHost = $this->normalizeHost((string) parse_url($hotUrl, PHP_URL_HOST));
        $hotPort = (int) (parse_url($hotUrl, PHP_URL_PORT) ?: 0);
        $requestHost = $this->normalizeHost($this->requestHost($request));

        $shouldUseBuildAssets = ($requestHost !== '' && ! $this->isLocalHost($requestHost) && $this->isLocalHost($hotHost))
            || ($hotHost !== '' && $hotPort > 0 && ! $this->canReachViteDevServer($hotHost, $hotPort));

        Vite::useHotFile($shouldUseBuildAssets ? $fallbackHotFile : $hotFile);
    }

    private function requestScheme(Request $request): string
    {
        $forwarded = trim((string) $request->headers->get('x-forwarded-proto'));

        if ($forwarded !== '') {
            return strtolower(explode(',', $forwarded)[0]);
        }

        return $request->getScheme();
    }

    private function requestHost(Request $request): string
    {
        $forwardedHost = trim((string) $request->headers->get('x-forwarded-host'));

        if ($forwardedHost !== '') {
            return trim(explode(',', $forwardedHost)[0]);
        }

        return trim((string) $request->getHttpHost());
    }

    private function canReachViteDevServer(string $host, int $port): bool
    {
        $connectionHost = str_contains($host, ':') ? '[' . $host . ']' : $host;
        $connection = @stream_socket_client(
            'tcp://' . $connectionHost . ':' . $port,
            $errorNumber,
            $errorMessage,
            0.2
        );

        if (! is_resource($connection)) {
            return false;
        }

        fclose($connection);

        return true;
    }

    private function normalizeHost(string $host): string
    {
        return strtolower(trim($host, "[] \t\n\r\0\x0B"));
    }

    private function isLocalHost(string $host): bool
    {
        return in_array($this->normalizeHost($host), ['127.0.0.1', '::1', 'localhost'], true);
    }
}
