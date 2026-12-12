<?php

declare(strict_types=1);

namespace App\Domain\Payments;

use App\Models\Payment;

/**
 * CMI (Centre Monétique Interbancaire, Maroc), modèle « 3D Pay Hosting », hash version 3 (SHA-512).
 * Le client est envoyé sur la page de paiement CMI par un formulaire POST ; la banque rappelle
 * notre URL de callback (serveur à serveur) : seul ce callback, signé, valide le paiement.
 */
final class CmiGateway
{
    public function __construct(
        private readonly string $clientId,
        private readonly string $storeKey,
        private readonly string $gatewayUrl,
    ) {}

    public static function fromConfig(): self
    {
        return new self((string) config('services.cmi.client_id'), (string) config('services.cmi.store_key'), (string) config('services.cmi.gateway_url'));
    }

    public function isConfigured(): bool
    {
        return $this->clientId !== '' && $this->storeKey !== '' && str_starts_with($this->gatewayUrl, 'https://');
    }

    public function gatewayUrl(): string
    {
        return $this->gatewayUrl;
    }

    /**
     * Champs du formulaire envoyé à CMI (avec le hash).
     *
     * @param  array{email:string, name:string, phone?:string|null}  $customer
     * @return array<string, string>
     */
    public function formFields(Payment $payment, array $customer, string $okUrl, string $failUrl, string $callbackUrl, string $lang): array
    {
        $fields = [
            'clientid' => $this->clientId,
            'amount' => number_format($payment->amount_cents / 100, 2, '.', ''),
            'currency' => '504', // MAD (ISO 4217)
            'oid' => $payment->order_id,
            'okUrl' => $okUrl,
            'failUrl' => $failUrl,
            'callbackUrl' => $callbackUrl,
            'shopurl' => $okUrl,
            'trantype' => 'PreAuth',
            'storetype' => '3D_PAY_HOSTING',
            'hashAlgorithm' => 'ver3',
            'lang' => in_array($lang, ['fr', 'en', 'ar'], true) ? $lang : 'fr',
            'rnd' => bin2hex(random_bytes(10)),
            'encoding' => 'UTF-8',
            'refreshtime' => '5',
            'email' => $customer['email'],
            'BillToName' => mb_substr($customer['name'], 0, 60),
            'tel' => (string) ($customer['phone'] ?? ''),
            'AutoRedirect' => 'true',
        ];
        $fields['HASH'] = $this->hash($fields);

        return $fields;
    }

    /**
     * Hash ver3 : valeurs triées par nom de champ (insensible à la casse), sans « hash » ni « encoding »,
     * « \ » et « | » échappés, jointes par « | », suivies de la clé du magasin ; SHA-512 puis base64.
     *
     * @param  array<string, mixed>  $params
     */
    public function hash(array $params): string
    {
        $keys = array_filter(array_keys($params), fn ($k) => ! in_array(strtolower((string) $k), ['hash', 'encoding'], true));
        natcasesort($keys);
        $escape = fn ($v) => str_replace('|', '\\|', str_replace('\\', '\\\\', trim((string) $v)));
        $plain = '';
        foreach ($keys as $k) {
            $plain .= $escape($params[$k]).'|';
        }
        $plain .= $escape($this->storeKey);

        return base64_encode(pack('H*', hash('sha512', $plain)));
    }

    /** @param array<string, mixed> $params */
    public function verify(array $params): bool
    {
        $given = (string) ($params['HASH'] ?? $params['hash'] ?? '');

        return $given !== '' && hash_equals($this->hash($params), $given);
    }
}
