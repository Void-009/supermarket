<?php

namespace App\Support;

use App\Models\User;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use PragmaRX\Google2FA\Google2FA;

class TotpAuthenticator
{
    public function __construct(private readonly Google2FA $google2fa = new Google2FA)
    {
    }

    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    public function verify(string $secret, string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';

        if ($code === '' || strlen($code) < 6) {
            return false;
        }

        return (bool) $this->google2fa->verifyKey($secret, $code);
    }

    public function otpAuthUrl(User $user, string $secret): string
    {
        $issuer = config('app.name', 'App');

        return $this->google2fa->getQRCodeUrl($issuer, $user->email, $secret);
    }

    public function qrCodeDataUri(User $user, string $secret): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'eccLevel' => EccLevel::M,
            'scale' => 6,
            'returnResource' => false,
            'outputBase64' => false,
        ]);

        $png = (new QRCode($options))->render($this->otpAuthUrl($user, $secret));

        return 'data:image/png;base64,'.base64_encode($png);
    }

    public function currentOtp(string $secret): string
    {
        return $this->google2fa->getCurrentOtp($secret);
    }
}
