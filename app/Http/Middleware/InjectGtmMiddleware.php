<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InjectGtmMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $containerId = config('tagmanager.container_id');
        $injectPublic = (bool) config('tagmanager.inject_public', true);
        $environment = config('tagmanager.environment');

        if (blank($containerId) || ! $injectPublic) {
            return $response;
        }

        // Only inject into HTML responses for public pages.
        if (! $response->headers->has('Content-Type')
            || ! str_contains($response->headers->get('Content-Type'), 'text/html')
        ) {
            return $response;
        }

        $gtmScript = $this->buildGtmScript($containerId, $environment);

        $content = $response->getContent();

        if (str_contains($content, '<head')) {
            $content = str_replace('<head', $gtmScript.'<head', $content);
        } elseif (str_contains($content, '<body')) {
            $content = str_replace('<body', $gtmScript.'<body', $content);
        } else {
            $content = $gtmScript.$content;
        }

        $response->setContent($content);

        return $response;
    }

    private function buildGtmScript(string $containerId, ?string $environment): string
    {
        $gtmUrl = 'https://www.googletagmanager.com/gtm.js?id='.$containerId;
        if (! blank($environment)) {
            $gtmUrl .= '&l='.$environment;
        }

        return <<<HTML
<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'{$gtmUrl}'+dl;f.parentNode.insertBefore(j,f);})(window,document,'script',
'dataLayer');</script>
<!-- End Google Tag Manager -->
HTML;
    }
}
