<?php

namespace App\Http\Controllers;

use App\Support\Cyrillic;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ContentController extends Controller
{
    /** Eski manzillar: bu parametrlar bilan kelganlarga avvalgidek ilovaning o'zi ochiladi. */
    private const APP_PARAMS = ['startapp', 'tgWebAppStartParam', 'admin_tree', 'api', 'dev'];

    /**
     * Bosh sahifa. Telegram tugmasi ham shu manzilni ochadi, lekin u ma'lumotni
     * #tgWebApp... qismida yuboradi — server uni ko'rmaydi, sahifadagi skript /app ga o'tkazadi.
     */
    public function home(Request $request): View|BinaryFileResponse
    {
        if (array_intersect(self::APP_PARAMS, array_keys($request->query()))) {
            return response()->file(public_path('app.html'), ['X-Robots-Tag' => 'noindex']);
        }

        return $this->homeView();
    }

    public function homeCyrillic(): Response
    {
        return $this->cyrillic($this->homeView()->with('cyrillic', true));
    }

    public function show(string $page): View
    {
        $data = config('content.pages')[$page] ?? abort(404);

        return view('content.'.$page, ['page' => $data, 'path' => $page]);
    }

    public function showCyrillic(string $page): Response
    {
        return $this->cyrillic($this->show($page)->with('cyrillic', true));
    }

    public function sitemap(): Response
    {
        return response()
            ->view('sitemap', ['pages' => ['' => config('content.home'), ...config('content.pages')]])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /api/',
            'Disallow: /export/',
            '',
            'Sitemap: '.rtrim(config('app.url'), '/').'/sitemap.xml',
            '',
        ];

        return response(implode("\n", $lines))->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    private function homeView(): View
    {
        return view('content.home', ['page' => config('content.home'), 'path' => '']);
    }

    private function cyrillic(View $view): Response
    {
        return response(Cyrillic::html($view->render(), ['', ...array_keys(config('content.pages'))]));
    }
}
