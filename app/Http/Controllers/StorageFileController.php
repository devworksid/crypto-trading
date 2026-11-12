<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\Deposit;
use App\Models\KycSubmission;
use App\Models\Withdrawal;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves files from storage/app/public. Production blocks the /storage/
 * symlink path, so every upload is reached through Laravel instead.
 *
 * Two rules the old route closures did not enforce:
 *  - the resolved file must stay inside storage/app/public, so "../" in the
 *    URL can never reach .env or anything else on the server;
 *  - identity documents and money/chat evidence (PRIVATE_DIRECTORIES) are
 *    never served publicly, only through secure() to their owner or an admin.
 */
class StorageFileController extends Controller
{
    public const PRIVATE_DIRECTORIES = ['kyc', 'deposits', 'withdrawals', 'chat'];

    public function public(string $path): BinaryFileResponse
    {
        abort_if(self::isPrivate($path), 404);

        return $this->serve($this->resolve($path), private: false);
    }

    public function secure(Request $request, string $path): BinaryFileResponse
    {
        abort_unless(self::isPrivate($path), 404);

        $file = $this->resolve($path);
        $user = $request->user();

        abort_unless($user->role === 'admin' || $this->ownerId($path) === $user->id, 403);

        return $this->serve($file, private: true);
    }

    public static function isPrivate(string $path): bool
    {
        $first = strtok(ltrim(str_replace('\\', '/', $path), '/'), '/');

        return in_array($first, self::PRIVATE_DIRECTORIES, true);
    }

    /**
     * Public URL for a stored path: private directories go through the
     * authenticated route, everything else through /files/.
     */
    public static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $path = ltrim($path, '/');

        return self::isPrivate($path)
            ? route('files.secure', ['path' => $path])
            : asset('files/'.$path);
    }

    private function resolve(string $path): string
    {
        abort_if($path === '' || str_contains($path, "\0"), 404);

        $root = realpath(storage_path('app/public'));
        $file = realpath($root.DIRECTORY_SEPARATOR.$path);

        abort_unless(
            $root !== false && $file !== false && is_file($file)
                && str_starts_with($file, $root.DIRECTORY_SEPARATOR),
            404
        );

        return $file;
    }

    private function serve(string $file, bool $private): BinaryFileResponse
    {
        $response = response()->file($file, [
            'Content-Type' => mime_content_type($file) ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);

        // BinaryFileResponse marks itself public by default, which would let
        // the CDN cache an identity document for the next visitor.
        if ($private) {
            $response->setPrivate();
            $response->headers->addCacheControlDirective('no-store');
        } else {
            $response->setPublic();
            $response->setMaxAge(31536000);
        }

        return $response;
    }

    private function ownerId(string $path): ?int
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');

        $owner = match (strtok($path, '/')) {
            'kyc' => KycSubmission::where('id_front', $path)
                ->orWhere('id_back', $path)
                ->orWhere('selfie', $path)
                ->value('user_id'),
            'deposits' => Deposit::where('proof_image', $path)->value('user_id'),
            'withdrawals' => Withdrawal::where('proof_image', $path)->value('user_id'),
            'chat' => ChatMessage::where('attachment_path', $path)->first()?->conversation?->user_id,
            default => null,
        };

        return $owner !== null ? (int) $owner : null;
    }
}
