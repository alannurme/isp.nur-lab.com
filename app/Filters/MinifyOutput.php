<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class MinifyOutput implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // Do nothing before request
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $body = $response->getBody();
        if (!$body || !is_string($body)) {
            return;
        }

        $contentType = $response->getHeaderLine('Content-Type');
        // Apply only to HTML responses (or default HTML responses where header is not yet set)
        if ($contentType === '' || stripos($contentType, 'text/html') !== false) {
            // Strip HTML comments (preserving conditional comments)
            $clean = preg_replace('/<!--(?!\s*(?:\[if [^\]]+]|<!|>))(?:(?!-->).)*-->/s', '', $body);
            // Compress extra blank lines and spaces outside tags
            $clean = preg_replace('/(\r?\n)+[ \t]*/', "\n", $clean);
            $clean = preg_replace('/>[ \t]*\n[ \t]*</', '><', $clean);
            $response->setBody($clean);
        }
    }
}
