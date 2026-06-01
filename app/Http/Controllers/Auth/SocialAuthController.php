<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthController extends Controller
{
    private function driver()
    {
        return Socialite::driver('azure')
            ->stateless()
            ->setHttpClient(new \GuzzleHttp\Client([
                'verify' => 'C:/xampp_new/php/extras/ssl/cacert.pem',
            ]));
    }

    public function redirect()
    {
        return $this->driver()->redirect();
    }

    public function callback()
    {
        $microsoftUser = $this->driver()->user();
        $microsoftIdHash = hash('sha256', $microsoftUser->getId());

        $user = User::where('microsoft_id_hash', $microsoftIdHash)->first()
            ?? User::where('email', $microsoftUser->getEmail())->first();

        if ($user) {
            if (is_null($user->microsoft_id)) {
                $user->update(['microsoft_id' => $microsoftUser->getId()]);
            }
        } else {
            $nameParts = explode(' ', $microsoftUser->getName() ?? '', 2);
            $user = User::create([
                'prenom'       => $nameParts[0] ?? 'Utilisateur',
                'nom'          => $nameParts[1] ?? 'Microsoft',
                'email'        => $microsoftUser->getEmail(),
                'microsoft_id' => $microsoftUser->getId(),
                'password'     => bcrypt(str()->random(32)),
                'statut_compte' => 'actif',
                'type_compte'   => 'interne',
            ]);
        }

        if ($user->statut_compte !== 'actif') {
            return redirect()->route('login')->withErrors([
                'email' => 'Votre compte est suspendu. Contactez un administrateur.',
            ]);
        }

        Auth::login($user, true);

        return redirect()->intended(route('dashboard'));
    }
}
