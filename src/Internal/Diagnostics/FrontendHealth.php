<?php

declare(strict_types=1);

namespace Playwright\Symfony\Ux\Internal\Diagnostics;

use Playwright\Network\RequestInterface;
use Playwright\Network\ResponseInterface;
use Playwright\Page\PageInterface;
use Symfony\Component\DomCrawler\UriResolver;

/** Listeners have the same lifetime as the test's isolated browser context. */
/** @internal */
final class FrontendHealth
{
    /** @var list<string> */
    private array $issues = [];

    /** @var list<array{key: string, url: string, issue: string, unknown: bool, resource: string}> */
    private array $networkIssues = [];

    /** @var array<string, int> */
    private array $fetchRedirectResponses = [];

    public function __construct(private readonly PageInterface $page, private readonly ?FailureTracker $journal = null)
    {
        $page->events()->onResponse(function (ResponseInterface $response): void {
            // Read the event snapshot only: issuing RPC inside an event can re-enter transport dispatch.
            $headers = array_change_key_case($response->headers(), CASE_LOWER);
            if (200 === $response->status() && isset($headers['x-playwright-php-redirect'])) {
                $url = $response->url();
                $this->fetchRedirectResponses[$url] = ($this->fetchRedirectResponses[$url] ?? 0) + 1;
            }
        });
        $page->events()->onRequestFailed(function (RequestInterface $request): void {
            $details = $request->failure();
            $failure = $details['errorText'] ?? 'Request failed';
            if (str_contains($failure, 'ERR_ABORTED')) {
                return;
            }
            $path = parse_url($request->url(), PHP_URL_PATH);
            $this->networkIssues[] = [
                'key' => $request->method().' '.$request->url(),
                'issue' => 'Network: '.$failure.' '.(is_string($path) ? $path : '[unknown path]'),
                'url' => $request->url(),
                'unknown' => null === $details,
                'resource' => $request->resourceType(),
            ];
        });
    }

    /** Capture before another mount replaces the current document. */
    public function captureRuntimeErrors(): void
    {
        $health = $this->page->evaluate('() => {
            const bridge = window.__PLAYWRIGHT_SYMFONY_UX__;
            if (!bridge) return {};
            return { errors: bridge.errors.splice(0) };
        }');
        if (!is_array($health)) {
            return;
        }
        foreach (is_array($health['errors'] ?? null) ? $health['errors'] : [] as $error) {
            if (is_string($error)) {
                $this->issues[] = 'JavaScript: '.$error;
            }
        }
    }

    /** @return list<string> */
    public function issues(): array
    {
        $this->captureRuntimeErrors();
        $issues = $this->issues;
        $redirects = $this->followedNavigationRedirects();
        $fetchRedirects = $this->fetchRedirectResponses;
        foreach ($this->networkIssues as $failure) {
            $fetchRedirect = 'fetch' === $failure['resource'] && ($fetchRedirects[$failure['url']] ?? 0) > 0;
            if ($failure['unknown'] && ('document' === $failure['resource'] || $fetchRedirect) && ($redirects[$failure['key']] ?? 0) > 0) {
                --$redirects[$failure['key']];
                if ($fetchRedirect) {
                    --$fetchRedirects[$failure['url']];
                }
                continue;
            }
            $issues[] = $failure['issue'];
        }
        $expectedFailures = [];
        foreach ($this->journal?->expectedFailures() ?? [] as $request) {
            $key = $request->status.' '.$request->uri;
            $expectedFailures[$key] = ($expectedFailures[$key] ?? 0) + 1;
        }
        foreach ($this->journal?->unexpectedFailures() ?? [] as $request) {
            $issues[] = sprintf('UX: unacknowledged %s response %d (%s)', $request->id, $request->status, $request->exception->class ?? 'no PHP exception');
        }
        foreach ($this->page->consoleMessages(['filter' => 'all']) as $message) {
            if ('error' === $message->type()) {
                $url = $message->location()['url'] ?? null;
                if (is_string($url) && [] === $message->args()
                    && 1 === preg_match('/^Failed to load resource: the server responded with a status of ([45][0-9]{2})(?: \([^\n]*\))?$/D', $message->text(), $matches)
                    && ($expectedFailures[$matches[1].' '.$url] ?? 0) > 0) {
                    --$expectedFailures[$matches[1].' '.$url];
                    continue;
                }
                $issues[] = 'Console: '.$message->text();
            }
        }

        return array_values(array_unique($issues));
    }

    /**
     * The pinned transport ends a navigation redirect with 204, then navigates
     * again; fetch redirects use a synthetic 200 with a transport header.
     * Interrupted source requests can emit requestfailed without failure() metadata.
     * Allow one such interruption per kernel redirect followed
     * by a successful destination request. Fetches also require their observed
     * transport redirect header. Keep explicit failures and unrelated fetches.
     *
     * @return array<string, int>
     */
    private function followedNavigationRedirects(): array
    {
        $requests = $this->journal?->requests->since() ?? [];
        $counts = [];
        foreach ($requests as $index => $request) {
            if (null === $request->redirectTo || !in_array($request->status, [301, 302, 303, 307, 308], true)) {
                continue;
            }
            $destination = UriResolver::resolve($request->redirectTo, $request->uri);
            foreach (array_slice($requests, $index + 1) as $later) {
                if ($later->uri === $destination && $later->status >= 200 && $later->status < 300) {
                    $key = $request->method.' '.$request->uri;
                    $counts[$key] = ($counts[$key] ?? 0) + 1;
                    break;
                }
            }
        }

        return $counts;
    }
}
