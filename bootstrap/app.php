<?php

use App\Http\Middleware\GuestPageCache;
use App\Http\Middleware\IsAdmin;
use App\Http\Middleware\UtmTracking;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;

use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Support\Facades\Auth;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            UtmTracking::class,
            GuestPageCache::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'paytr/callback',
            'logout',
            'api/analytics/collect',
        ]);

        $middleware->alias([
            'is_admin' => IsAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $handleCsrfMismatch = function (Request $request) {
            if ($request->is('logout') || $request->routeIs('logout')) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('home')->with('success', 'Güvenli bir şekilde çıkış yapıldı.');
            }

            if ($request->expectsJson() || $request->ajax()) {
                $request->session()->regenerateToken();

                return response()->json([
                    'status' => 'error',
                    'message' => 'Oturum güvenlik anahtarınız yenilendi. Lütfen tekrar deneyin.',
                    'csrf_token' => $request->session()->token(),
                ], 419);
            }

            $request->session()->regenerateToken();

            if ($request->is('sepet/ekle/*')) {
                $productId = $request->route('id');
                $product = $productId ? \App\Models\Product::find($productId) : null;
                if ($product) {
                    return redirect()->route('product.show', $product->slug)
                        ->with('error', 'Sayfa güvenlik anahtarınız yenilendi, lütfen sipariş butonuna tekrar tıklayın.');
                }

                return redirect()->route('cart.index')
                    ->with('error', 'Sayfa güvenlik anahtarınız yenilendi, lütfen tekrar deneyin.');
            }

            if ($request->is('kendi-buketini-olustur/*')) {
                return redirect()->route('custom-bouquet.index')
                    ->withInput($request->except('_token'))
                    ->with('error', 'Sayfa güvenlik anahtarınız yenilendi, lütfen tekrar deneyin.');
            }

            if ($request->is('sepet-giris*') || $request->is('odeme*') || $request->is('sepet/*')) {
                $target = ! empty(session('cart', [])) ? 'checkout' : 'cart.index';

                return redirect()->route($target)
                    ->withInput($request->except('_token'))
                    ->with('error', 'Ödeme güvenlik anahtarınız yenilendi, bilgilerinizi kontrol edip devam edin.');
            }

            if ($request->is('login') || $request->routeIs('login')) {
                return redirect()->route('login')->with('status', 'Oturum anahtarınız tazelendi, lütfen tekrar giriş yapın.');
            }

            if (Auth::check() && $request->is('admin*')) {
                $user = Auth::user();
                if ($user && ($user->is_admin || in_array($user->role, ['admin', 'superadmin']))) {
                    return redirect()->route('dashboard');
                }
            }

            $referer = (string) $request->headers->get('referer', '');
            $fallbackUrl = $referer !== '' ? $referer : route('products.index');

            return redirect()->to($fallbackUrl)
                ->with('error', 'Oturum güvenlik anahtarınız yenilendi. Lütfen işleminizi tekrarlayın.');
        };

        // 419 Page Expired (CSRF) Hatasını Yakala ve Asla Beyaz Hata Ekranı Gösterme
        $exceptions->render(function (HttpException $e, Request $request) use ($handleCsrfMismatch) {
            if ($e->getStatusCode() === 419) {
                return $handleCsrfMismatch($request);
            }
        });

        $exceptions->render(function (TokenMismatchException $e, Request $request) use ($handleCsrfMismatch) {
            return $handleCsrfMismatch($request);
        });
    })->create();
