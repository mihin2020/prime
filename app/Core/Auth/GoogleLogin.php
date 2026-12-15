<?php

declare(strict_types=1);

namespace App\Core\Auth;

use App\Core\Settings\SettingsRepository;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Connexion et inscription par Google : OAuth 2.0 « code d'autorisation » avec PKCE (SEC-AUTH-09).
 * Les identifiants viennent de Paramètres > Connexion avec Google (le secret est chiffré en base).
 * Seuls l'identité de base (openid, e-mail, profil) est demandée ; aucune donnée Google n'est conservée
 * en dehors de l'identifiant « sub ».
 */
class GoogleLogin
{
    private const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

    public function __construct(private readonly SettingsRepository $settings) {}

    /** Actif seulement si la case est cochée et que les deux identifiants sont renseignés. */
    public function enabled(): bool
    {
        return (bool) $this->settings->get('google_login_enabled', false) && $this->clientId() !== '' && $this->clientSecret() !== '';
    }

    public function redirectUri(): string
    {
        return route('google.callback');
    }

    /**
     * Prépare la demande d'autorisation : mémorise état et vérificateur PKCE en session.
     *
     * @return string adresse Google vers laquelle envoyer le visiteur
     */
    public function authorizationUrl(string $from): string
    {
        $state = Str::random(40);
        $verifier = Str::random(96);
        session(['google.state' => $state, 'google.verifier' => $verifier, 'google.from' => $from]);

        return self::AUTH_URL.'?'.http_build_query([
            'client_id' => $this->clientId(),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
            'prompt' => 'select_account',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Échange le code contre l'identité Google de la personne.
     *
     * @return array{sub: string, email: string, email_verified: bool, given_name: ?string, family_name: ?string, name: ?string}
     */
    public function identity(string $code, string $verifier): array
    {
        $token = Http::asForm()->timeout(15)->post(self::TOKEN_URL, [
            'code' => $code,
            'client_id' => $this->clientId(),
            'client_secret' => $this->clientSecret(),
            'redirect_uri' => $this->redirectUri(),
            'grant_type' => 'authorization_code',
            'code_verifier' => $verifier,
        ])->throw()->json('access_token');
        if (! is_string($token) || $token === '') {
            throw new RuntimeException('Jeton Google absent de la réponse.');
        }

        $info = Http::withToken($token)->acceptJson()->timeout(15)->get(self::USERINFO_URL)->throw()->json();
        if (! is_array($info) || empty($info['sub']) || empty($info['email'])) {
            throw new RuntimeException('Identité Google incomplète.');
        }

        return [
            'sub' => (string) $info['sub'],
            'email' => Str::lower((string) $info['email']),
            'email_verified' => filter_var($info['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'given_name' => isset($info['given_name']) ? (string) $info['given_name'] : null,
            'family_name' => isset($info['family_name']) ? (string) $info['family_name'] : null,
            'name' => isset($info['name']) ? (string) $info['name'] : null,
        ];
    }

    private function clientId(): string
    {
        return trim((string) $this->settings->get('google_login_client_id', ''));
    }

    private function clientSecret(): string
    {
        return trim((string) $this->settings->get('google_login_client_secret', ''));
    }
}
