<?php

namespace App\Services;

/**
 * ============================================================
 *  AppTrovo License Verification SDK
 * ============================================================
 *
 *  Drop this file into any PHP/Laravel product sold on AppTrovo.
 *  Verifies a license key against the AppTrovo API.
 *
 *  Authors: set your product slug ONCE in config/apptrovo.php
 *
 *      return [
 *          'product_slug' => 'your-product-slug',
 *      ];
 *
 *  Buyers NEVER need to enter or configure the product slug —
 *  they only enter their license key during /install.
 *
 *  Usage:
 *      $license = new AppTrovoLicense();                 // reads config
 *      $license = new AppTrovoLicense('slug-override');  // or explicit
 *      $result  = $license->verify($licenseKey, $domain);
 *      $license->sendFeedback($licenseKey, $domain, 'bug', $subject, $message);
 *
 *  @version 3.1.1
 *  @link    https://apptrovo.com/pages/license-integration-guide
 */

class AppTrovoLicense
{
    /**
     * AppTrovo API base URL (hardcoded — not configurable).
     */
    private const API_URL = 'https://apptrovo.com/api/v1/licenses/verify';
    private const FEEDBACK_URL = 'https://apptrovo.com/api/v1/licenses/feedback';

    /**
     * HTTP timeout in seconds (hardcoded — not configurable).
     */
    private const HTTP_TIMEOUT = 15;
    private const HTTP_CONNECT_TIMEOUT = 5;

    /**
     * Product slug this install is expected to match. Optional. When set,
     * the SDK enforces that the verified license is for this product.
     */
    private ?string $productSlug;

    /**
     * @param string|null $productSlug  Product slug override (defaults to config('apptrovo.product_slug') in Laravel)
     */
    public function __construct(?string $productSlug = null)
    {
        $this->productSlug = $productSlug ?: $this->resolveSlugFromConfig();
    }

    /**
     * Verify a license key against the AppTrovo API.
     *
     * This is the only license check the SDK performs. It is intended to be
     * called once during the web installer flow. There is no re-check on
     * subsequent requests and no offline grace period.
     *
     * @param string      $licenseKey  The UUID license key from the buyer
     * @param string|null $domain      The domain to bind/validate (e.g., $_SERVER['HTTP_HOST'])
     * @return array{valid: bool, license_type: ?string, licensed_to: ?string, domain: ?string,
     *               expires_at: ?string, support_expires_at: ?string, support_active: bool,
     *               product: ?array{id: int, slug: string, name: string, retired: bool},
     *               failure_reason: ?string}
     */
    public function verify(string $licenseKey, ?string $domain = null): array
    {
        $licenseKey = trim($licenseKey);
        if (empty($licenseKey)) {
            return $this->fail('License key is required.');
        }

        $params = ['license_key' => $licenseKey];
        if ($this->productSlug) {
            $params['product_slug'] = $this->productSlug;
        }
        if ($domain) {
            $params['domain'] = $this->cleanDomain($domain);
        }

        $url = self::API_URL . '?' . http_build_query($params);

        $response = $this->httpGet($url);

        if ($response === null) {
            return $this->fail('Unable to reach the license server. Please check your internet connection and try again.');
        }

        $data = json_decode($response, true);
        if (!is_array($data) || !isset($data['valid'])) {
            return $this->fail('Invalid response from license server.');
        }

        // Defensive check: if the author baked a product slug into config
        // but the server returned a DIFFERENT product, reject. Prevents a
        // license key for product A from activating a deployed product B.
        if ($data['valid'] && $this->productSlug) {
            $returnedSlug = $data['product']['slug'] ?? null;
            if ($returnedSlug && $returnedSlug !== $this->productSlug) {
                return $this->fail('License key is for a different product.');
            }
        }

        return $data;
    }

    /**
     * Send a customer's bug report or feature request to the product's author.
     *
     * Call it from your server only: the license key must never reach the
     * browser. The domain must be the one this license is activated on.
     *
     * @param string $type     'bug', 'suggestion' (feature request) or 'feedback'
     * @param string $subject  3-150 characters
     * @param string $message  10-5000 characters
     * @param array{app_version?: string, page_url?: string, environment?: string} $context
     * @return array{sent: bool, message: string}
     */
    public function sendFeedback(string $licenseKey, string $domain, string $type, string $subject, string $message, array $context = []): array
    {
        if (!$this->productSlug) {
            return ['sent' => false, 'message' => 'Product slug is not configured.'];
        }

        $body = json_encode([
            'license_key'  => trim($licenseKey),
            'product_slug' => $this->productSlug,
            'domain'       => $this->cleanDomain($domain),
            'type'         => $type,
            'subject'      => $subject,
            'message'      => $message,
        ] + $context, JSON_INVALID_UTF8_SUBSTITUTE);

        $ch = curl_init(self::FEEDBACK_URL);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => self::HTTP_TIMEOUT,
            CURLOPT_CONNECTTIMEOUT => self::HTTP_CONNECT_TIMEOUT,
            CURLOPT_HTTPHEADER     => [
                'Accept: application/json',
                'Content-Type: application/json',
                'User-Agent: AppTrovo-SDK/3.1',
            ],
        ]);

        $response = curl_exec($ch);
        $status   = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        // 202: the same report was already received within the last hour.
        if ($status === 201 || $status === 202) {
            return ['sent' => true, 'message' => 'Thank you. Your report was sent.'];
        }

        $data = is_string($response) ? json_decode($response, true) : null;

        return [
            'sent'    => false,
            'message' => $data['failure_reason'] ?? $data['message'] ?? 'The report could not be sent. Please try again later.',
        ];
    }

    // ──────────────────────────────────────────────────
    //  Private helpers
    // ──────────────────────────────────────────────────

    /**
     * Resolve the product slug from Laravel config. Returns null if not set,
     * in which case the SDK verifies without a slug hint and accepts whatever
     * product the key resolves to on the server.
     */
    private function resolveSlugFromConfig(): ?string
    {
        if (function_exists('config')) {
            $slug = config('apptrovo.product_slug');
            if (is_string($slug) && $slug !== '') {
                return $slug;
            }
        }

        return null;
    }

    private function httpGet(string $url): ?string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => self::HTTP_TIMEOUT,
            CURLOPT_CONNECTTIMEOUT => self::HTTP_CONNECT_TIMEOUT,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTPHEADER     => [
                'Accept: application/json',
                'User-Agent: AppTrovo-SDK/3.1',
            ],
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);

        if ($error || $httpCode !== 200) {
            return null;
        }

        return $response;
    }

    private function fail(string $reason): array
    {
        return [
            'valid'              => false,
            'license_id'         => null,
            'product_id'         => null,
            'product'            => null,
            'license_type'       => null,
            'licensed_to'        => null,
            'domain'             => null,
            'expires_at'         => null,
            'support_expires_at' => null,
            'support_active'     => false,
            'failure_reason'     => $reason,
        ];
    }

    private function cleanDomain(string $domain): string
    {
        $domain = strtolower(trim($domain));
        $domain = preg_replace('#^https?://#', '', $domain);
        $domain = rtrim($domain, '/');
        return $domain;
    }
}
