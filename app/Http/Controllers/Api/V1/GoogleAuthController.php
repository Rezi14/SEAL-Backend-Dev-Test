<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\DTOs\GoogleUserDTO;
use App\Application\UseCases\Auth\AuthenticateWithGoogleUseCase;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\GoogleTokenLoginRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class GoogleAuthController extends Controller
{
    public function redirect(Request $request): JsonResponse|RedirectResponse
    {
        /** @var \Laravel\Socialite\Two\AbstractProvider $driver */
        $driver = Socialite::driver('google');
        $redirectUrl = $driver->stateless()->redirect()->getTargetUrl();

        if ($request->boolean('raw_redirect')) {
            return redirect()->away($redirectUrl);
        }

        return response()->json([
            'success' => true,
            'message' => 'Google OAuth authorization URL generated.',
            'data' => [
                'redirect_url' => $redirectUrl,
            ],
        ]);
    }

    public function callback(AuthenticateWithGoogleUseCase $useCase): JsonResponse
    {
        try {
            /** @var \Laravel\Socialite\Two\AbstractProvider $driver */
            $driver = Socialite::driver('google');
            $googleUser = $driver->stateless()->user();
        } catch (Throwable $exception) {
            return response()->json([
                'success' => false,
                'error_code' => 'OAUTH_CALLBACK_FAILED',
                'message' => 'Unable to authenticate with Google OAuth.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        return $this->issueTokenResponse($googleUser, $useCase);
    }

    public function tokenLogin(GoogleTokenLoginRequest $request, AuthenticateWithGoogleUseCase $useCase): JsonResponse
    {
        try {
            /** @var \Laravel\Socialite\Two\AbstractProvider $driver */
            $driver = Socialite::driver('google');
            $googleUser = $driver->stateless()->userFromToken($request->validated('access_token'));
        } catch (Throwable $exception) {
            return response()->json([
                'success' => false,
                'error_code' => 'INVALID_GOOGLE_TOKEN',
                'message' => 'The provided Google access token is invalid or expired.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        return $this->issueTokenResponse($googleUser, $useCase);
    }

    private function issueTokenResponse(object $googleUser, AuthenticateWithGoogleUseCase $useCase): JsonResponse
    {
        $email = $googleUser->getEmail();

        if (empty($email)) {
            return response()->json([
                'success' => false,
                'error_code' => 'OAUTH_EMAIL_MISSING',
                'message' => 'Google account did not provide a valid email address.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $result = $useCase->execute(new GoogleUserDTO(
            googleId: (string) $googleUser->getId(),
            name: (string) ($googleUser->getName() ?: $googleUser->getNickname() ?: 'Google User'),
            email: (string) $email,
            avatar: $googleUser->getAvatar(),
        ));

        return response()->json([
            'success' => true,
            'message' => $result['is_new_user']
                ? 'Account created and authenticated via Google OAuth.'
                : 'Authenticated via Google OAuth.',
            'data' => [
                'user' => new UserResource($result['user']),
                'is_new_user' => $result['is_new_user'],
                'token_type' => 'Bearer',
                'access_token' => $result['token'],
            ],
        ]);
    }
}
