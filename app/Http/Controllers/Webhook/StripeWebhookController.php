<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Services\Payment\StripeWebhookProcessor;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;

/**
 * Endpoint de webhook de Stripe por tenant.
 *
 * Ruta: POST /webhooks/stripe/{tenant_slug}
 * Sin CSRF (no es un form), sin auth, sin tenant.header (el slug está en URL).
 *
 * Verificación de firma garantiza que el request viene de Stripe usando el
 * webhook_secret específico del tenant. Si un atacante intenta enviar un
 * webhook falso a `/webhooks/stripe/otro-tenant`, no tendrá la signing
 * secret correcta y la verificación falla → 400.
 */
class StripeWebhookController extends Controller
{
    public function __construct(private readonly StripeWebhookProcessor $processor) {}

    public function handle(Request $request, string $tenantSlug): Response
    {
        $tenant = Tenant::where('slug', $tenantSlug)->first();
        if (! $tenant) {
            // No leak de qué slugs existen — responder 400 genérico.
            return response('Bad Request', 400);
        }

        $payload = $request->getContent();
        $sigHeader = (string) $request->header('Stripe-Signature', '');

        try {
            $this->processor->process($tenant, $payload, $sigHeader);
        } catch (SignatureVerificationException $e) {
            Log::warning('Stripe webhook signature failed', [
                'tenant' => $tenantSlug,
                'error'  => $e->getMessage(),
            ]);
            return response('Invalid signature', 400);
        } catch (\Throwable $e) {
            Log::error('Stripe webhook processing error', [
                'tenant' => $tenantSlug,
                'error'  => $e->getMessage(),
            ]);
            // 500 hace que Stripe retry-ee. Útil para errores transitorios.
            return response('Processing error', 500);
        }

        return response('OK', 200);
    }
}
